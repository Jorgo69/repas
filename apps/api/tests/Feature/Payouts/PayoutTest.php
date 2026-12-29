<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Argent sortant : l'exemple de 5 600 F, retraits, remboursements, preuves et caisse.
 */

declare(strict_types=1);

use App\Modules\Content\Models\StoredFile;
use App\Modules\Money\Enums\AccountType as A;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderClock;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payouts\Models\Refund;
use App\Modules\Payouts\Models\Withdrawal;
use App\Modules\Sales\Models\SaleDish;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\StartSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Numéro de retrait utilisable. */
function payout(Shop $shop, int $hours = -1): PayoutAccount
{
    return PayoutAccount::query()->create(['shop_id' => $shop->id, 'network' => 'mtn', 'phone_encrypted' => '+2290197112233', 'phone_last4' => '2233', 'holder_name' => 'Afi Dossou', 'usable_from' => now()->addHours($hours), 'is_default' => true]);
}

beforeEach(function (): void {
    Storage::fake();
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 20);
    $this->balance = fn (A $type, ?string $shop = null): int => app(Ledger::class)->balance($type, $shop);
    $this->earn = function (array $change = []): void {
        $token = paidOrder($this->sale, $change);
        $order = Order::query()->latest('id')->firstOrFail();
        $code = $this->getJson("/v1/tracking/{$token}")->json('handover_code');
        $this->asUser($this->shop->user);
        $this->postJson("/v1/my-shop/orders/{$order->id}/handover", ['code' => $code])->assertOk();
    };
    $this->proof = fn (): string => $this->postJson('/v1/team/proofs', ['file' => photo(9)])->assertCreated()->json('id');
    $this->send = fn (string $path, array $change = []) => $this->postJson("/v1/team/{$path}/sent", ['paid_from' => 'own_funds', 'sent_reference' => 'MP-123', 'proof_file_id' => ($this->proof)(), 'send_cost' => 100, ...$change]);
});

it('tombe juste jusqu’au dernier franc sur 5 600 F', function (): void {
    // Plats 5 000 F, livraison 500 F, frais de paiement 100 F, commission 10 %
    DB::table('setting_versions')->insert(['id' => (string) Str::uuid7(), 'key' => 'payment_fee_rate_bp', 'value' => '179', 'applies_from' => now()->subMinute(), 'created_at' => now()]);
    Cache::flush();
    $line = $this->sale->dishes->first();
    ($this->earn)(['mode' => 'delivery', 'place' => ['description' => 'Portail vert', 'latitude' => 6.3700, 'longitude' => 2.4100], 'items' => [['sale_dish_id' => $line->id, 'quantity' => 2, 'option_ids' => $line->dish->groups->first()->options->modelKeys()]]]);
    $order = Order::query()->sole();
    expect($order->only(['total_amount', 'shop_amount', 'commission_amount']))->toBe(['total_amount' => 5600, 'shop_amount' => 5000, 'commission_amount' => 500])->and(($this->balance)(A::Aggregator))->toBe(5500);

    payout($this->shop);
    $this->getJson('/v1/my-shop/earnings')->assertJsonPath('available', 5000)->assertJsonPath('fee_amount', 100);
    $id = $this->postJson('/v1/my-shop/withdrawals', ['amount' => 5000])->assertCreated()->json('id');
    $this->asStaff('finance');
    $this->getJson('/v1/team/withdrawals')->assertJsonPath('data.0.net_amount', 4900)->assertJsonPath('data.0.phone', null);
    $this->postJson("/v1/team/withdrawals/{$id}/take")->assertOk();
    $this->getJson('/v1/team/withdrawals')->assertJsonPath('data.0.phone', '+2290197112233');
    ($this->send)("withdrawals/{$id}")->assertOk();
    ($this->send)("withdrawals/{$id}")->assertConflict();
    $this->postJson('/v1/team/fund-recoveries', ['amount' => 5001, 'cost' => 0, 'reference' => 'FP-1'])->assertUnprocessable();
    $this->postJson('/v1/team/fund-recoveries', ['amount' => 5000, 'cost' => 0, 'reference' => 'FP-1'])->assertCreated();
    $this->postJson('/v1/team/fund-recoveries', ['amount' => 1, 'cost' => 0, 'reference' => 'fp-1'])->assertUnprocessable();

    // Il reste exactement notre part
    $this->getJson('/v1/team/cash')->assertJsonPath('now', ['aggregator' => 500, 'advanced' => 0, 'shops' => 0, 'refunds' => 0, 'ours_pending' => 0, 'ours' => 500]);
    $this->postJson('/v1/team/cash-checks', ['real_amount' => 500])->assertCreated()->assertJsonPath('gap', 0);
    $this->asUser($this->shop->user);
    $seen = $this->getJson('/v1/my-shop/earnings')->assertJsonPath('withdrawals.0.status', 'sent');
    expect($seen->json('withdrawals.0.proof_url'))->toContain('/private-files/')->and((int) DB::table('money_lines')->sum('amount'))->toBe(0);
});

it('refuse une demande trop petite, trop grande, en double ou vers un numéro trop neuf', function (): void {
    foreach (range(1, 3) as $i) {
        ($this->earn)();
    }
    $ask = fn (int $amount) => $this->postJson('/v1/my-shop/withdrawals', ['amount' => $amount]);
    $ask(3000)->assertUnprocessable()->assertJsonPath('error.fields.amount', 'Ajoutez d’abord votre numéro de retrait.');
    $account = payout($this->shop, 5);
    $ask(3000)->assertUnprocessable();
    $account->update(['usable_from' => now()->subHour()]);
    $ask(1999)->assertUnprocessable()->assertJsonPath('error.fields.amount', 'Minimum 2000 F.');
    $ask(5401)->assertUnprocessable();
    $id = $ask(5400)->assertCreated()->json('id');
    $ask(2000)->assertConflict();
    // La base refuse aussi une deuxième demande ouverte
    expect(fn () => DB::transaction(fn () => Withdrawal::query()->findOrFail($id)->replicate(['id', 'reference'])->fill(['reference' => 'RT-X'])->save()))->toThrow(QueryException::class);
    $this->postJson("/v1/my-shop/withdrawals/{$id}/cancel")->assertOk();
    $this->postJson("/v1/my-shop/withdrawals/{$id}/cancel")->assertConflict();
    $this->getJson('/v1/my-shop/earnings')->assertJsonPath('available', 5400)->assertJsonPath('requested', 0);
});

it('laisse un seul membre envoyer, et rend la somme si l’envoi échoue', function (): void {
    ($this->earn)();
    ($this->earn)();
    payout($this->shop);
    $id = $this->postJson('/v1/my-shop/withdrawals', ['amount' => 3600])->assertCreated()->json('id');
    $this->asStaff('finance');
    $this->postJson("/v1/team/withdrawals/{$id}/take")->assertOk();
    $this->asStaff('finance');
    $this->postJson("/v1/team/withdrawals/{$id}/take")->assertConflict()->assertJsonPath('error.code', 'already_taken');
    ($this->send)("withdrawals/{$id}")->assertConflict()->assertJsonPath('error.code', 'already_taken');
    $this->asUser($this->shop->user);
    $this->postJson("/v1/my-shop/withdrawals/{$id}/cancel")->assertConflict();
    $this->asStaff('support');
    $this->getJson('/v1/team/withdrawals')->assertForbidden();
    $mine = $this->asStaff('finance');
    Withdrawal::query()->update(['taken_by_staff_id' => $mine->id]);
    $this->postJson("/v1/team/withdrawals/{$id}/sent", ['paid_from' => 'own_funds', 'sent_reference' => 'MP-1', 'send_cost' => 0, 'proof_file_id' => $id])->assertUnprocessable();
    $this->postJson("/v1/team/withdrawals/{$id}/failed", ['reason' => 'Numéro bloqué.'])->assertOk();
    $this->asUser($this->shop->user);
    $this->getJson('/v1/my-shop/earnings')->assertJsonPath('available', 3600)->assertJsonPath('withdrawals.0.failure_reason', 'Numéro bloqué.');
});

it('rend un paiement arrivé trop tard, avec sa preuve', function (): void {
    SaleDish::query()->update(['max_quantity' => 1]);
    $token = $this->postJson('/v1/orders', cart($this->sale))->json('tracking_token');
    $this->postJson("/v1/tracking/{$token}/payments")->assertCreated();
    $this->travel(11)->minutes();
    app(OrderClock::class)->tick();
    $this->postJson('/v1/orders', cart($this->sale))->assertCreated();
    $this->postJson('/v1/simulated-payments/'.Payment::query()->value('merchant_reference'), ['result' => 'approved'])->assertOk();
    $this->postJson("/v1/tracking/{$token}/payment-check")->assertOk();
    $refund = Refund::query()->sole();
    expect($refund->amount)->toBe(2083)->and($refund->cause->value)->toBe('late_payment');
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('refunds', [['amount' => 2083, 'is_sent' => false]]);

    $this->asStaff('finance');
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'refunds');
    $this->getJson('/v1/team/payment-issues')->assertJsonCount(0, 'data');
    $this->postJson("/v1/team/refunds/{$refund->id}/take")->assertOk();
    $this->postJson("/v1/team/refunds/{$refund->id}/failed", ['reason' => 'Numéro éteint'])->assertOk();
    $this->getJson('/v1/team/refunds')->assertJsonPath('data.0.status', 'to_retry');
    $this->postJson("/v1/team/refunds/{$refund->id}/take")->assertOk();
    ($this->send)("refunds/{$refund->id}", ['paid_from' => 'aggregator', 'send_cost' => 30])->assertOk();
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('refunds.0.is_sent', true);
    // Frais de paiement et d'envoi : pour nous, car le client n'y est pour rien
    expect(($this->balance)(A::CustomerRefunds))->toBe(0)->and(($this->balance)(A::Aggregator))->toBe(2000 - 2113)->and(DB::table('messages_sent')->where('template', 'refund_sent')->count())->toBe(1);
});

it('montre une somme fausse à la finance', function (): void {
    $token = $this->postJson('/v1/orders', cart($this->sale))->json('tracking_token');
    $this->postJson("/v1/tracking/{$token}/payments")->assertCreated();
    $this->postJson('/v1/simulated-payments/'.Payment::query()->value('merchant_reference'), ['result' => 'wrong_amount'])->assertOk();
    $this->postJson("/v1/tracking/{$token}/payment-check")->assertOk();
    $this->asStaff('finance');
    $id = $this->getJson('/v1/team/payment-issues')->assertJsonPath('data.0.issue', 'amount')->json('data.0.id');
    $this->postJson("/v1/team/payment-issues/{$id}/resolve", ['reason' => 'Vu avec FedaPay'])->assertOk();
    $this->postJson("/v1/team/payment-issues/{$id}/resolve", ['reason' => 'Encore'])->assertConflict();
    $this->getJson('/v1/team/payment-issues')->assertJsonCount(0, 'data');
});

it('demande une raison pour un écart, et garde une correction visible', function (): void {
    ($this->earn)();
    $this->travel(1)->days();
    $this->asStaff('finance');
    expect(array_column($this->getJson('/v1/team/todo')->json('data'), 'key'))->toContain('cash');
    $this->postJson('/v1/team/cash-checks', ['real_amount' => 1950])->assertUnprocessable()->assertJsonPath('error.code', 'invalid_fields');
    $this->postJson('/v1/team/cash-checks', ['real_amount' => 1950, 'comment' => 'Frais non annoncés'])->assertCreated()->assertJsonPath('gap', -50);
    expect(array_column($this->getJson('/v1/team/todo')->json('data'), 'key'))->not->toContain('cash');
    $this->postJson('/v1/team/money-corrections', ['account' => 'aggregator', 'amount' => -50, 'comment' => 'Frais non annoncés du 6'])->assertForbidden();
    $this->asStaff('admin');
    $this->postJson('/v1/team/money-corrections', ['account' => 'aggregator', 'amount' => -50, 'comment' => 'Frais non annoncés du 6'])->assertCreated();
    $this->getJson('/v1/team/cash')->assertJsonPath('now.aggregator', 1950)->assertJsonPath('now.ours', 150)->assertJsonPath('moves.0.reason', 'correction')->assertJsonPath('checks.0.real', 1950);
    expect(StoredFile::query()->count())->toBe(0);
});
