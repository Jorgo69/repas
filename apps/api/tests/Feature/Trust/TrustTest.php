<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:55
 *
 * @ Description: Réclamations, aide et avis : chaque « ça tourne mal » est joué une fois.
 */

declare(strict_types=1);

use App\Modules\Money\Enums\AccountType as A;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\HandoverClock;
use App\Modules\Payouts\Models\Refund;
use App\Modules\Trust\Models\Claim;
use App\Modules\Trust\Services\Claims;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake();
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 20);
    $this->available = fn (): int => -app(Ledger::class)->balance(A::ShopAvailable, $this->shop->id);
    // Commande remise, avec ou sans code
    $this->given = function (bool $withCode = true): string {
        $token = paidOrder($this->sale);
        $order = Order::query()->latest('id')->firstOrFail();
        $this->travelTo($order->slot->starts_at->addHour());
        $this->asUser($this->shop->user);
        $code = $withCode ? $this->getJson("/v1/tracking/{$token}")->json('handover_code') : null;
        $this->postJson("/v1/my-shop/orders/{$order->id}/handover", ['code' => $code])->assertOk();

        return $token;
    };
    $this->claim = fn (string $token, array $change = []) => $this->postJson("/v1/tracking/{$token}/claims", ['type' => 'missing', 'description' => 'Il manque le poisson', 'wish' => 'partial_refund', 'amount' => 500, ...$change]);
});

it('rend une partie quand la vendeuse est d’accord, sans commission dessus', function (): void {
    $token = ($this->given)();
    expect(($this->available)())->toBe(1800);
    $photo = $this->postJson("/v1/tracking/{$token}/photos", ['file' => photo(4)])->assertCreated()->json('id');
    $other = paidOrder(openSale($this->shop));
    ($this->claim)($other, ['file_ids' => [$photo]])->assertConflict();
    ($this->claim)($token, ['amount' => 5000])->assertUnprocessable();
    ($this->claim)($token, ['file_ids' => [$photo]])->assertCreated();
    ($this->claim)($token)->assertConflict();

    $claim = $this->getJson('/v1/my-shop/claims')->assertJsonPath('data.0.wished_amount', 500)->assertJsonCount(1, 'data.0.photos')->json('data.0.id');
    $this->postJson("/v1/my-shop/claims/{$claim}/answer", ['agrees' => true])->assertOk();
    $this->postJson("/v1/my-shop/claims/{$claim}/answer", ['agrees' => true])->assertConflict();
    // 500 F rendus : 450 sur ses gains, 50 de commission que nous rendons
    expect(($this->available)())->toBe(1350)->and(Refund::query()->sole()->only(['amount', 'charged_to_shop']))->toBe(['amount' => 500, 'charged_to_shop' => 450])->and((int) DB::table('money_lines')->sum('amount'))->toBe(0);
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('claim.status', 'accepted')->assertJsonPath('refunds.0.amount', 500)->assertJsonPath('claim_types', []);
});

it('retient l’argent d’une remise sans code jusqu’à la décision de l’équipe', function (): void {
    $token = ($this->given)(false);
    ($this->claim)($token, ['type' => 'not_received', 'wish' => 'partial_refund'])->assertUnprocessable();
    ($this->claim)($token, ['type' => 'not_received', 'wish' => 'full_refund'])->assertCreated();
    $id = Claim::query()->value('id');
    $this->postJson("/v1/my-shop/claims/{$id}/answer", ['agrees' => false])->assertUnprocessable();
    $this->postJson("/v1/my-shop/claims/{$id}/answer", ['agrees' => false, 'answer' => 'Je l’ai donné à son frère'])->assertOk();
    $this->travel(30)->hours();
    app(HandoverClock::class)->tick();
    expect(($this->available)())->toBe(0);

    $this->asStaff('support');
    expect(array_column($this->getJson('/v1/team/todo')->json('data'), 'key'))->toContain('claims');
    $this->getJson('/v1/team/claims')->assertJsonPath('data.0.shop_answer', 'Je l’ai donné à son frère')->assertJsonPath('data.0.max_refund', 2083)->assertJsonPath('data.0.customer_history', ['orders' => 1, 'claims' => 1]);
    $this->postJson("/v1/team/claims/{$id}/decision", ['decision' => 'refund', 'amount' => 2084, 'reason' => 'Rien ne prouve la remise'])->assertUnprocessable();
    $this->postJson("/v1/team/claims/{$id}/decision", ['decision' => 'refund', 'amount' => 2083, 'reason' => 'Rien ne prouve la remise'])->assertOk();
    // Tout est rendu : il ne lui reste que les frais de paiement à supporter
    expect(($this->available)())->toBe(-83)->and(DB::table('messages_sent')->whereIn('template', ['claim_refund', 'claim_refund_shop'])->count())->toBe(2);
});

it('libère l’argent après un refus', function (): void {
    $token = ($this->given)(false);
    ($this->claim)($token)->assertCreated();
    $id = Claim::query()->value('id');
    // Pas de réponse à temps : l'équipe prend la suite
    $this->travel(13)->hours();
    app(Claims::class)->tick();
    $this->postJson("/v1/my-shop/claims/{$id}/answer", ['agrees' => true])->assertConflict();
    $this->asStaff('support');
    $this->postJson("/v1/team/claims/{$id}/decision", ['decision' => 'refuse', 'reason' => 'La photo montre le poisson.'])->assertOk();
    $this->postJson("/v1/team/claims/{$id}/decision", ['decision' => 'refuse', 'reason' => 'Encore'])->assertConflict();
    $this->travel(12)->hours();
    app(HandoverClock::class)->tick();
    expect(($this->available)())->toBe(1800);
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('claim.decision_reason', 'La photo montre le poisson.');
});

it('annule la commande d’un plat jamais arrivé', function (): void {
    $token = paidOrder($this->sale);
    ($this->claim)($token, ['type' => 'not_received', 'wish' => 'full_refund'])->assertConflict();
    $this->travelTo($this->sale->slots->first()->ends_at->addMinute());
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('claim_types', ['not_received']);
    ($this->claim)($token, ['type' => 'not_received', 'wish' => 'full_refund'])->assertCreated();
    $this->asUser($this->shop->user);
    $this->postJson('/v1/my-shop/claims/'.Claim::query()->value('id').'/answer', ['agrees' => true])->assertOk();
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('status', 'cancelled')->assertJsonPath('refunds.0.amount', 2083);
    expect(Refund::query()->sole()->cause->value)->toBe('not_delivered')->and(($this->available)())->toBe(-83);
});

it('laisse signaler à nouveau un autre plat promis et jamais venu', function (): void {
    $token = ($this->given)();
    ($this->claim)($token, ['wish' => 'new_dish'])->assertCreated();
    $this->postJson('/v1/my-shop/claims/'.Claim::query()->value('id').'/answer', ['agrees' => true])->assertOk();
    expect(Refund::query()->count())->toBe(0);
    ($this->claim)($token, ['wish' => 'full_refund'])->assertCreated();
});

it('arrête les ventes tout de suite quand un client est malade', function (): void {
    $token = ($this->given)();
    ($this->claim)($token, ['type' => 'food_poisoning', 'wish' => 'full_refund', 'description' => 'Malade toute la nuit'])->assertCreated();
    expect($this->shop->refresh()->status->value)->toBe('suspended');
    $this->asStaff('support');
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'poisoning');
});

it('n’accepte plus de réclamation après trois semaines', function (): void {
    $token = ($this->given)();
    $this->travel(22)->days();
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('claim_types', []);
    ($this->claim)($token)->assertConflict();
});

it('publie un seul avis par commande livrée, avec une réponse', function (): void {
    $paid = paidOrder($this->sale);
    $this->postJson("/v1/tracking/{$paid}/rating", ['score' => 5])->assertConflict();
    $token = ($this->given)();
    $this->postJson("/v1/tracking/{$token}/rating", ['score' => 6])->assertUnprocessable();
    $this->postJson("/v1/tracking/{$token}/rating", ['score' => 4, 'comment' => 'Écrivez-moi au 0197112233'])->assertUnprocessable();
    $this->postJson("/v1/tracking/{$token}/rating", ['score' => 4, 'comment' => 'Très bon'])->assertCreated();
    $this->postJson("/v1/tracking/{$token}/rating", ['score' => 1])->assertConflict();
    $id = $this->getJson('/v1/my-shop/ratings')->assertJsonPath('count', 1)->json('data.0.id');
    $this->postJson("/v1/my-shop/ratings/{$id}/reply", ['reply' => 'Merci !'])->assertOk();
    $this->postJson("/v1/my-shop/ratings/{$id}/reply", ['reply' => 'Bis'])->assertConflict();
    $this->getJson("/v1/shops/{$this->shop->slug}")->assertJsonPath('rating', ['average' => 4, 'count' => 1])->assertJsonPath('reviews.0.reply', 'Merci !')->assertJsonPath('reviews.0.name', 'Koffi');
    // Signalé puis retiré par l'équipe : il ne compte plus
    $this->postJson('/v1/reports', ['type' => 'rating', 'id' => $id, 'reason' => 'fake'])->assertCreated();
    $this->asStaff('support');
    $item = $this->getJson('/v1/team/moderation')->assertJsonPath('data.0.title', 'Avis 4 sur 5, '.$this->shop->name)->json('data.0.id');
    $this->postJson("/v1/team/moderation/{$item}/decision", ['decision' => 'remove', 'reason' => 'Faux avis'])->assertOk();
    $this->getJson("/v1/shops/{$this->shop->slug}")->assertJsonPath('rating', null);
});

it('refuse l’avis de la vendeuse sur sa propre boutique', function (): void {
    $token = ($this->given)();
    Order::query()->update(['user_id' => $this->shop->user_id]);
    $this->postJson("/v1/tracking/{$token}/rating", ['score' => 5])->assertConflict();
});

it('répond une seule fois à une demande d’aide, les retards en haut', function (): void {
    $this->getJson('/v1/help')->assertJsonPath('answer_hours', 4);
    $this->postJson('/v1/help-requests', ['message' => 'Je ne trouve pas mon code'])->assertUnprocessable();
    $token = paidOrder($this->sale);
    $this->postJson('/v1/help-requests', ['message' => 'Je ne trouve pas mon code', 'tracking_token' => $token])->assertCreated();
    $this->postJson('/v1/help-requests', ['message' => 'Comment vendre ici ?', 'contact' => 'afi@example.test'])->assertCreated();
    $this->travel(5)->hours();
    $this->asStaff('support');
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'help_late')->assertJsonPath('data.0.count', 2);
    $row = $this->getJson('/v1/team/help-requests')->assertJsonPath('data.0.is_late', true)->json('data.0');
    expect($row['order_reference'])->toStartWith('WD-');
    $this->postJson("/v1/team/help-requests/{$row['id']}/answer", ['answer' => 'Il est sur la page de votre commande.'])->assertOk();
    $this->postJson("/v1/team/help-requests/{$row['id']}/answer", ['answer' => 'Encore'])->assertConflict();
    expect(DB::table('messages_sent')->where('template', 'help_answer')->count())->toBe(1);
});
