<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:03
 *
 * @ Description: Payer : une seule fois, avec la bonne somme, même en retard ou annoncé dix fois.
 */

declare(strict_types=1);

use App\Modules\Messages\Jobs\DeliverMessage;
use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderClock;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Jobs\CheckPayment;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\FedaPayGateway;
use App\Modules\Payments\Services\SimulatedGateway;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 1);
    $this->order = fn (): string => $this->postJson('/v1/orders', cart($this->sale))->assertCreated()->json('tracking_token');
    $this->pay = fn (string $token) => $this->postJson("/v1/tracking/{$token}/payments");
    $this->check = fn (string $token) => $this->postJson("/v1/tracking/{$token}/payment-check");
    $this->answer = fn (string $result, ?string $reference = null) => app(SimulatedGateway::class)->answer($reference ?? Payment::query()->latest('id')->value('merchant_reference'), $result);
    $this->balance = fn (AccountType $type, ?string $shop = null): int => app(Ledger::class)->balance($type, $shop);
});

it('paie, écrit l’argent et prévient les deux', function (): void {
    $token = ($this->order)();
    $url = ($this->pay)($token)->assertCreated()->json('url');
    expect($url)->toContain('/paiement-simule/WD-2027-');
    ($this->check)($token)->assertJsonPath('status', 'to_pay');
    ($this->answer)('approved');
    ($this->check)($token)->assertJsonPath('status', 'paid');
    ($this->check)($token)->assertJsonPath('status', 'paid');
    // 2 000 F de plat, 83 F gardés par l'agrégateur
    expect(($this->balance)(AccountType::Aggregator))->toBe(2000)->and(($this->balance)(AccountType::ShopPending, $this->shop->id))->toBe(-1800)->and(($this->balance)(AccountType::CommissionPending))->toBe(-200)
        ->and(DB::table('money_moves')->count())->toBe(1)->and(DB::table('messages_sent')->pluck('template')->sort()->values()->all())->toBe(['order_new', 'order_paid']);
    ($this->pay)($token)->assertConflict();
});

it('garde un seul lien : un refus, puis une réussite, une seule somme', function (): void {
    $token = ($this->order)();
    $first = ($this->pay)($token)->json('url');
    ($this->answer)('refused');
    expect(($this->pay)($token)->json('url'))->toBe($first)->and(Payment::query()->count())->toBe(1);
    // Il a payé, puis perdu le réseau : relancer ne fait pas payer deux fois
    ($this->answer)('approved');
    ($this->pay)($token)->assertCreated()->assertJsonPath('url', null);
    expect(Order::query()->sole()->status->value)->toBe('paid');
});

it('accepte un paiement en retard s’il reste un plat, sinon le doit au client', function (): void {
    $late = ($this->order)();
    ($this->pay)($late);
    $this->travel(11)->minutes();
    app(OrderClock::class)->tick();
    $winner = ($this->order)();
    ($this->answer)('approved');
    ($this->check)($late)->assertJsonPath('status', 'expired');
    $this->getJson("/v1/tracking/{$late}")->assertJsonPath('payment_issue', 'late');
    expect(($this->balance)(AccountType::CustomerRefunds))->toBe(-2083)->and(($this->balance)(AccountType::CommissionPending))->toBe(83)->and(DB::table('messages_sent')->where('template', 'payment_to_return')->count())->toBe(1)->and((int) SaleDish::query()->value('taken_quantity'))->toBe(1);

    // La portion revient : le retard passe
    ($this->pay)($winner);
    $this->travel(11)->minutes();
    app(OrderClock::class)->tick();
    ($this->answer)('approved');
    ($this->check)($winner)->assertJsonPath('status', 'paid');
    expect((int) SaleDish::query()->value('taken_quantity'))->toBe(1);
});

it('met de côté une somme fausse et un double paiement', function (): void {
    $token = ($this->order)();
    ($this->pay)($token);
    ($this->answer)('wrong_amount');
    ($this->check)($token)->assertJsonPath('status', 'to_pay');
    expect(Payment::query()->sole()->issue?->value)->toBe('amount');
    // Un second lien, payé, puis un ancien lien payé aussi
    ($this->pay)($token);
    $old = Payment::query()->latest('id')->first();
    $this->travel(24)->hours();
    Order::query()->update(['reserved_until' => now()->addMinutes(10)]);
    ($this->pay)($token);
    expect(Payment::query()->count())->toBe(3);
    ($this->answer)('approved');
    ($this->check)($token)->assertJsonPath('status', 'paid');
    ($this->answer)('approved', $old->merchant_reference);
    CheckPayment::dispatchSync($old->id);
    expect($old->refresh()->issue?->value)->toBe('double');
});

it('reprend la réservation, trois fois au plus', function (): void {
    $token = ($this->order)();
    foreach ([201, 201, 409] as $status) {
        $this->travel(11)->minutes();
        app(OrderClock::class)->tick();
        ($this->pay)($token)->assertStatus($status);
    }
    Sale::query()->update(['status' => 'paused']);
    Order::query()->update(['reservations' => 1]);
    ($this->pay)($token)->assertConflict()->assertJsonPath('error.code', 'sale_closed');
});

it('vérifie seul, de moins en moins souvent, puis abandonne après un jour', function (): void {
    $token = ($this->order)();
    ($this->pay)($token);
    $payment = Payment::query()->sole();
    CheckPayment::dispatchSync($payment->id);
    expect($payment->refresh()->next_check_at?->toIso8601ZuluString())->toBe('2027-01-06T09:01:00Z');
    $payment->update(['checks' => 15]);
    CheckPayment::dispatchSync($payment->id);
    expect($payment->refresh()->next_check_at?->toIso8601ZuluString())->toBe('2027-01-06T09:10:00Z');
    $this->travel(26)->hours();
    CheckPayment::dispatchSync($payment->id);
    expect($payment->refresh()->status->value)->toBe('expired')->and($payment->next_check_at)->toBeNull();
});

it('parle à FedaPay sans rien dire du client', function (): void {
    config(['services.fedapay.secret_key' => 'sk_sandbox_essai']);
    app()->bind(PaymentGateway::class, FedaPayGateway::class);
    $answers = Http::sequence()
        ->push(['v1/transaction' => ['id' => 77, 'status' => 'pending', 'payment_url' => 'https://sandbox-process.fedapay.com/abc']], 200)
        ->push(['v1/transaction' => ['id' => 77, 'status' => 'declined', 'amount' => 2000]], 200)
        ->push(['v1/transaction' => ['id' => 77, 'status' => 'approved', 'amount' => 2000, 'fees' => 83, 'amount_debited' => 2083]], 200)
        ->push(['message' => 'panne'], 500);
    Http::fake(['sandbox-api.fedapay.com/*' => $answers]);
    $token = ($this->order)();
    ($this->pay)($token)->assertCreated()->assertJsonPath('url', 'https://sandbox-process.fedapay.com/abc');
    Http::assertSent(fn ($request) => $request['amount'] === 2000 && str_ends_with($request['callback_url'], $token) && ! isset($request['customer']) && ! str_contains($request->body(), 'Koffi'));
    ($this->check)($token)->assertJsonPath('status', 'to_pay');
    ($this->check)($token)->assertJsonPath('status', 'paid');
    SaleDish::query()->update(['max_quantity' => 5]);
    ($this->pay)(($this->order)())->assertStatus(503)->assertJsonPath('error.code', 'payment_unavailable');
    expect(Payment::query()->count())->toBe(1);
});

it('n’écoute que FedaPay, et une seule fois', function (): void {
    Queue::fake([CheckPayment::class, DeliverMessage::class]);
    config(['services.fedapay.webhook_secret' => 'wh_essai']);
    ($this->pay)(($this->order)());
    Payment::query()->update(['provider' => 'fedapay', 'provider_reference' => '77']);
    $body = (string) json_encode(['id' => 'evt_1', 'name' => 'transaction.approved', 'entity' => ['id' => 77, 'status' => 'approved', 'customer' => ['email' => 'secret@example.test']]]);
    $send = function (string $secret, int $age = 0) use ($body) {
        $time = now()->getTimestamp() - $age;

        return $this->call('POST', '/v1/webhooks/fedapay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => "t={$time},s=".hash_hmac('sha256', $time.'.'.$body, $secret)], $body);
    };
    $send('faux')->assertStatus(400);
    $send('wh_essai', 600)->assertStatus(400);
    $send('wh_essai')->assertOk();
    $send('wh_essai')->assertOk();
    Queue::assertPushed(CheckPayment::class, 1);
    expect((string) DB::table('payment_events')->sole()->payload)->not->toContain('secret@example.test');
});

it('rejoue la fausse page de paiement', function (): void {
    $token = ($this->order)();
    ($this->pay)($token);
    $reference = Payment::query()->value('merchant_reference');
    $this->postJson("/v1/simulated-payments/{$reference}", ['result' => 'approved'])->assertOk()->assertJsonPath('return_url', config('app.web_url').'/suivi/'.$token);
    $this->postJson('/v1/simulated-payments/inconnu', ['result' => 'approved'])->assertNotFound();
});
