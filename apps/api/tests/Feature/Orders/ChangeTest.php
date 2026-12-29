<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:55
 *
 * @ Description: Imprévus d'une commande : annuler, modifier, déplacer, suspendre. L'argent tombe toujours juste.
 */

declare(strict_types=1);

use App\Modules\Money\Enums\AccountType as A;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\DateChanges;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payouts\Models\Refund;
use App\Modules\Sales\Models\SaleDish;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 20);
    $this->balance = fn (A $type, ?string $shop = null): int => app(Ledger::class)->balance($type, $shop);
    $this->track = fn (string $token) => $this->getJson("/v1/tracking/{$token}")->assertOk();
});

it('rend tout sauf les frais au client qui annule à temps', function (): void {
    $token = paidOrder($this->sale);
    ($this->track)($token)->assertJsonPath('can_cancel', true)->assertJsonPath('cancel_refund', 2000);
    $this->postJson("/v1/tracking/{$token}/cancel")->assertOk();
    $refund = Refund::query()->sole();
    expect($refund->amount)->toBe(2000)->and($refund->cause->value)->toBe('customer_cancel')->and($refund->payment_fee_kept)->toBe(83)->and($refund->charged_to_shop)->toBe(0);
    // Plus rien pour la vendeuse ni pour nous, et la portion revient
    expect([($this->balance)(A::ShopPending, $this->shop->id), ($this->balance)(A::CommissionPending), ($this->balance)(A::Commission), ($this->balance)(A::CustomerRefunds), ($this->balance)(A::Aggregator)])->toBe([0, 0, 0, -2000, 2000])
        ->and(SaleDish::query()->value('taken_quantity'))->toBe(0)->and(DB::table('messages_sent')->whereIn('template', ['order_cancelled', 'order_dropped'])->count())->toBe(2);
    ($this->track)($token)->assertJsonPath('status', 'cancelled')->assertJsonPath('handover_code', null)->assertJsonPath('refunds.0.amount', 2000)->assertJsonPath('can_cancel', false);
    $this->postJson("/v1/tracking/{$token}/cancel")->assertConflict();
});

it('n’annule plus après l’heure limite, ni après le début de la cuisine', function (): void {
    $token = paidOrder($this->sale);
    $late = paidOrder($this->sale);
    $order = Order::query()->oldest('id')->firstOrFail();
    $order->update(['status' => 'preparing']);
    $this->postJson("/v1/tracking/{$token}/cancel")->assertConflict()->assertJsonPath('error.message', 'La préparation a commencé : cette commande ne s’annule plus.');
    $this->travel(2)->days();
    $this->postJson("/v1/tracking/{$late}/cancel")->assertConflict();
    // Vente du jour même : l'heure limite ne compte pas, la cuisine oui
    $this->sale->slots()->update(['starts_at' => $this->sale->opens_at->addHours(2)]);
    $this->postJson("/v1/tracking/{$late}/cancel")->assertOk();
});

it('annule une commande pas encore payée, puis rend un paiement arrivé après', function (): void {
    $token = $this->postJson('/v1/orders', cart($this->sale))->json('tracking_token');
    $this->postJson("/v1/tracking/{$token}/payments")->assertCreated();
    $this->postJson("/v1/tracking/{$token}/cancel")->assertOk();
    expect(Refund::query()->count())->toBe(0);
    $this->postJson('/v1/simulated-payments/'.Payment::query()->value('merchant_reference'), ['result' => 'approved'])->assertOk();
    $this->postJson("/v1/tracking/{$token}/payment-check")->assertJsonPath('status', 'cancelled');
    expect(Refund::query()->sole()->amount)->toBe(2083);
});

it('fait supporter les frais à la vendeuse qui annule', function (): void {
    $token = paidOrder($this->sale);
    $id = Order::query()->value('id');
    $this->asUser();
    $this->postJson("/v1/my-shop/orders/{$id}/cancel", ['reason' => 'Plus de poisson'])->assertNotFound();
    $this->asUser($this->shop->user);
    $this->postJson("/v1/my-shop/orders/{$id}/cancel", ['reason' => 'Appelez-moi au 0197112233'])->assertUnprocessable()->assertJsonPath('error.code', 'contact_not_allowed');
    $this->postJson("/v1/my-shop/orders/{$id}/cancel", ['reason' => 'Plus de poisson'])->assertOk();
    expect(Refund::query()->sole()->only(['amount', 'charged_to_shop']))->toBe(['amount' => 2083, 'charged_to_shop' => 83])
        ->and(($this->balance)(A::ShopAvailable, $this->shop->id))->toBe(83)->and(($this->balance)(A::Commission))->toBe(0);
    ($this->track)($token)->assertJsonPath('cancel_reason', 'Plus de poisson');
    $this->getJson('/v1/my-shop/earnings')->assertJsonPath('available', -83);
});

it('rembourse tous les clients d’une vente annulée', function (): void {
    paidOrder($this->sale);
    paidOrder($this->sale);
    $this->postJson('/v1/orders', cart($this->sale))->assertCreated();
    $this->asUser($this->shop->user);
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/impact")->assertOk()->assertExactJson(['orders' => 2, 'amount' => 4166, 'is_soon' => false]);
    $this->postJson("/v1/my-shop/sales/{$this->sale->id}/cancel", ['reason' => 'Je suis malade'])->assertOk();
    expect(Order::query()->where('status', 'cancelled')->count())->toBe(3)->and(Refund::query()->sum('amount'))->toEqual(4166)->and((int) DB::table('money_lines')->sum('amount'))->toBe(0);
});

it('laisse changer le lieu, le jour et les choix, seulement au même prix', function (): void {
    $other = $this->sale->slots()->create(['starts_at' => now()->addDays(4), 'ends_at' => now()->addDays(4)->addHours(3)]);
    $line = $this->sale->dishes->first();
    $group = $line->dish->groups->first();
    $same = $group->options()->create(['name' => 'Œuf', 'extra_price' => 0, 'position' => 9, 'is_archived' => false]);
    $token = paidOrder($this->sale, ['mode' => 'delivery', 'place' => ['description' => 'Portail vert', 'latitude' => 6.3700, 'longitude' => 2.4100]]);
    $item = ($this->track)($token)->assertJsonPath('can_change', true)->json('items.0');
    $change = fn (array $data) => $this->patchJson("/v1/tracking/{$token}", $data);
    $change(['slot_id' => $other->id, 'place' => ['description' => 'Maison bleue', 'latitude' => 6.3701, 'longitude' => 2.4101], 'items' => [['id' => $item['id'], 'option_ids' => [$same->id]]]])->assertOk();
    ($this->track)($token)->assertJsonPath('slot.id', $other->id)->assertJsonPath('place.description', 'Maison bleue')->assertJsonPath('items.0.options', ['Œuf'])->assertJsonPath('amounts.total', Order::query()->value('total_amount'));
    expect(json_decode((string) DB::table('order_events')->whereNotNull('changes')->value('changes'), true)['avant']['place'])->toBe('Portail vert');
    // Plus cher : refusé, et rien ne bouge
    $change(['items' => [['id' => $item['id'], 'option_ids' => [$group->options->firstWhere('name', 'Poulet')->id]]]])->assertUnprocessable();
    $change(['place' => ['description' => 'Très loin', 'latitude' => 6.4600, 'longitude' => 2.3400]])->assertUnprocessable();
    ($this->track)($token)->assertJsonPath('items.0.options', ['Œuf'])->assertJsonPath('place.description', 'Maison bleue');
    $this->travel(3)->days();
    $change(['slot_id' => $other->id])->assertConflict()->assertJsonPath('error.code', 'sale_closed');
});

it('ne déplace une livraison qu’avec l’accord du client', function (): void {
    [$yes, $no, $silent] = [paidOrder($this->sale), paidOrder($this->sale), paidOrder($this->sale)];
    $slot = $this->sale->slots->first();
    $this->asUser($this->shop->user);
    $move = fn (string $from) => $this->postJson("/v1/my-shop/sales/{$this->sale->id}/date-changes", ['slot_id' => $slot->id, 'starts_at' => $from, 'ends_at' => '2027-01-12T14:00:00Z', 'reason' => 'Panne de gaz']);
    $move('2027-01-01T10:00:00Z')->assertUnprocessable();
    $move('2027-01-12T10:00:00Z')->assertCreated()->assertJsonPath('asked', 3);
    $move('2027-01-12T10:00:00Z')->assertConflict();
    // Le jour fermé ne se propose plus, et personne ne cuisine sans réponse
    expect($this->getJson("/v1/sales/{$this->sale->slug}")->json('slots'))->toHaveCount(1);
    $this->postJson("/v1/my-shop/sales/{$this->sale->id}/start-cooking", ['slot_id' => $slot->id])->assertJsonPath('count', 0);
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertJsonPath('orders.0.date_pending', true);

    ($this->track)($yes)->assertJsonPath('date_change.reason', 'Panne de gaz')->assertJsonPath('can_change', false);
    $this->postJson("/v1/tracking/{$yes}/date-answer", ['accepts' => true])->assertOk();
    $this->postJson("/v1/tracking/{$yes}/date-answer", ['accepts' => false])->assertConflict();
    ($this->track)($yes)->assertJsonPath('status', 'paid')->assertJsonPath('slot.starts_at', '2027-01-12T10:00:00Z')->assertJsonPath('date_change', null);
    $this->postJson("/v1/tracking/{$no}/date-answer", ['accepts' => false])->assertOk();
    ($this->track)($no)->assertJsonPath('status', 'cancelled')->assertJsonPath('refunds.0.amount', 2083);

    $this->travel(11)->hours();
    app(DateChanges::class)->tick();
    ($this->track)($silent)->assertJsonPath('status', 'paid');
    $this->travel(2)->hours();
    app(DateChanges::class)->tick();
    app(DateChanges::class)->tick();
    ($this->track)($silent)->assertJsonPath('status', 'cancelled')->assertJsonPath('refunds.0.amount', 2083);
});

it('montre avant de suspendre, puis rembourse si l’équipe le choisit', function (): void {
    $token = paidOrder($this->sale);
    $this->asStaff('admin');
    $this->getJson("/v1/team/shops/{$this->shop->id}/impact")->assertExactJson(['orders' => 1, 'amount' => 2083, 'is_soon' => false, 'open_sales' => 1]);
    $this->postJson("/v1/team/shops/{$this->shop->id}/suspend", ['reason' => 'Fausse pièce', 'cancel_orders' => true])->assertOk();
    ($this->track)($token)->assertJsonPath('status', 'cancelled')->assertJsonPath('cancel_reason', 'La boutique est fermée.');
    expect($this->sale->refresh()->status->value)->toBe('cancelled');
});

it('laisse l’équipe rembourser un plat jamais remis', function (): void {
    $token = paidOrder($this->sale);
    $this->travel(5)->days();
    $this->asStaff('support');
    expect(array_column($this->getJson('/v1/team/todo')->json('data'), 'key'))->toContain('orders_left');
    $id = $this->getJson('/v1/team/orders?left=1')->assertJsonCount(1, 'data')->json('data.0.id');
    $this->postJson("/v1/team/orders/{$id}/cancel", ['reason' => 'La vendeuse ne répond plus.'])->assertOk();
    ($this->track)($token)->assertJsonPath('refunds.0.amount', 2083);
    $this->getJson('/v1/team/orders?left=1')->assertJsonCount(0, 'data');
});
