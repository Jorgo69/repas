<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:03
 *
 * @ Description: Commander : prix, choix, dernier plat, maximum par personne, réservation et suivi.
 */

declare(strict_types=1);

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\Amounts;
use App\Modules\Orders\Services\OrderClock;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Models\SaleDish;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 3);
    $this->taken = fn (): int => (int) SaleDish::query()->value('taken_quantity');
    $this->proteins = $this->sale->dishes->first()->dish->groups->first()->options;
});

it('recalcule le total et fige les réglages du moment', function (): void {
    $items = [['sale_dish_id' => $this->sale->dishes->first()->id, 'quantity' => 2, 'option_ids' => $this->proteins->modelKeys()]];
    $place = ['description' => 'Portail vert', 'latitude' => 6.3556, 'longitude' => 2.4106];
    $answer = $this->postJson('/v1/orders', cart($this->sale, ['mode' => 'delivery', 'items' => $items, 'place' => $place, 'expected_total' => 5729]))->assertCreated();
    // 2 × (2 000 + 500) + 500 de livraison, plus 4 % du total débité
    $answer->assertJsonPath('amounts', ['dishes' => 5000, 'delivery' => 500, 'payment_fee' => 229, 'total' => 5729])->assertJsonPath('reserved_until', '2027-01-06T09:10:00Z');
    $order = Order::query()->sole();
    expect($order->only(['commission_amount', 'shop_amount']))->toBe(['commission_amount' => 500, 'shop_amount' => 5000])->and($order->rules['commission_rate_bp'])->toBe(1000)
        ->and($order->reference)->toStartWith('WD-2027-')->and(($this->taken)())->toBe(2)->and(DB::table('consents')->where('order_id', $order->id)->count())->toBe(1)
        ->and($order->getRawOriginal('handover_code_encrypted'))->not->toContain($order->handover_code_encrypted);
});

it('tombe juste avec les frais mesurés chez FedaPay', function (int $amount, int $fee): void {
    expect(Amounts::paymentFee($amount, 400))->toBe($fee);
})->with([[1000, 42], [4590, 191]]);

it('refuse un choix oublié, en trop, épuisé ou disparu', function (): void {
    $try = fn (array $options) => $this->postJson('/v1/orders', cart($this->sale, ['items' => [['sale_dish_id' => $this->sale->dishes->first()->id, 'quantity' => 1, 'option_ids' => $options]]]))->assertUnprocessable()->json('error.message');
    expect($try([]))->toBe('Choisissez « Protéine ».')->and($try([$this->proteins[0]->id, (string) Str::uuid7()]))->toContain('n’existe plus');
    DB::table('sale_sold_out_options')->insert(['sale_id' => $this->sale->id, 'option_id' => $this->proteins[0]->id]);
    expect($try([$this->proteins[0]->id]))->toBe('« Poisson » est épuisé.');
    DB::table('option_groups')->update(['max_choices' => 1]);
    DB::table('sale_sold_out_options')->delete();
    expect($try($this->proteins->modelKeys()))->toBe('« Protéine » : 1 choix au plus.')->and(($this->taken)())->toBe(0);
});

it('ne vend jamais plus que le maximum, et prend tout ou rien', function (): void {
    $dish = $this->sale->dishes->first();
    $line = static fn (int $quantity, $option) => ['sale_dish_id' => $dish->id, 'quantity' => $quantity, 'option_ids' => [$option->id]];
    // Deux compositions du même plat se comptent ensemble
    $this->postJson('/v1/orders', cart($this->sale, ['items' => [$line(2, $this->proteins[0]), $line(2, $this->proteins[1])]]))->assertConflict()->assertJsonPath('error.code', 'sold_out')->assertJsonPath('error.fields', ['items.0.quantity' => 'Maximum 3', 'items.1.quantity' => 'Maximum 3']);
    expect(($this->taken)())->toBe(0)->and(Order::query()->count())->toBe(0);
    $this->postJson('/v1/orders', cart($this->sale, ['items' => [$line(3, $this->proteins[0])]]))->assertCreated();
    $this->postJson('/v1/orders', cart($this->sale))->assertConflict()->assertJsonPath('error.message', '« Atassi » vient d’être épuisé.');
});

it('compte le maximum par numéro, et limite les commandes sans paiement', function (): void {
    SaleDish::query()->update(['max_per_customer' => 2, 'max_quantity' => 50]);
    $me = ['customer' => ['name' => 'Koffi', 'phone' => '01 97 22 33 44']];
    $this->postJson('/v1/orders', cart($this->sale, $me))->assertCreated();
    $this->postJson('/v1/orders', cart($this->sale, ['customer' => ['name' => 'Koffi', 'phone' => '+229 0197223344']]))->assertCreated();
    $this->postJson('/v1/orders', cart($this->sale, $me))->assertStatus(429);
    Order::query()->update(['status' => 'paid']);
    $this->postJson('/v1/orders', cart($this->sale, $me))->assertUnprocessable()->assertJsonPath('error.code', 'limit_per_customer');
});

it('refuse une vente fermée, un lieu trop loin et un total qui a changé', function (): void {
    $this->postJson('/v1/orders', cart($this->sale, ['expected_total' => 1]))->assertConflict()->assertJsonPath('error.code', 'changed_meanwhile')->assertJsonPath('error.fields.expected_total', '2083');
    $far = ['mode' => 'delivery', 'place' => ['description' => 'Très loin', 'latitude' => 9.3, 'longitude' => 2.6]];
    $this->postJson('/v1/orders', cart($this->sale, $far))->assertUnprocessable()->assertJsonPath('error.code', 'too_far');
    $this->postJson('/v1/orders', cart($this->sale, ['mode' => 'delivery', 'place' => ['description' => 'Sans repère']]))->assertUnprocessable()->assertJsonPath('error.fields', ['place.landmark_id' => 'Donnez votre position ou un repère proche.']);
    $this->postJson('/v1/orders', cart($this->sale, ['customer' => ['name' => 'Koffi', 'phone' => 'a@b.test']]))->assertUnprocessable();
    // L'heure compte, même si l'horloge des ventes est en retard
    $this->travelTo('2027-01-08 09:00:00');
    $this->postJson('/v1/orders', cart($this->sale))->assertConflict()->assertJsonPath('error.code', 'sale_closed');
});

it('rend les plats quand personne ne paie', function (): void {
    $token = $this->postJson('/v1/orders', cart($this->sale))->json('tracking_token');
    $this->travel(9)->minutes();
    app(OrderClock::class)->tick();
    expect(($this->taken)())->toBe(1);
    $this->travel(1)->minutes();
    app(OrderClock::class)->tick();
    app(OrderClock::class)->tick();
    expect(($this->taken)())->toBe(0);
    $this->getJson("/v1/tracking/{$token}")->assertOk()->assertJsonPath('status', 'expired')->assertJsonPath('handover_code', null);
});

it('montre la commande par son lien secret seulement, sans rien de privé avant le paiement', function (): void {
    $token = $this->postJson('/v1/orders', cart($this->sale))->json('tracking_token');
    $this->getJson("/v1/tracking/{$token}")->assertOk()->assertJsonPath('handover_code', null)->assertJsonPath('pickup_place', null)->assertJsonMissing(['Portail bleu'])->assertJsonPath('steps.0.status', 'to_pay');
    Order::query()->update(['status' => 'paid']);
    $seen = $this->getJson("/v1/tracking/{$token}")->assertJsonPath('pickup_place.description', 'Portail bleu');
    expect($seen->json('handover_code'))->toMatch('/^\d{4}$/')->and($seen->getContent())->not->toContain($this->shop->user->phone);
    // On ne cherche pas des liens au hasard
    foreach (range(1, 20) as $i) {
        $this->getJson('/v1/tracking/faux-'.$i)->assertNotFound();
    }
    $this->getJson('/v1/tracking/encore')->assertStatus(429);
});

it('retrouve ses commandes avec son numéro prouvé, et celles d’un autre jamais', function (): void {
    $me = $this->asUser();
    $this->asGuest();
    $this->postJson('/v1/orders', cart($this->sale, ['customer' => ['name' => 'Koffi', 'phone' => $me->phone]]))->assertCreated();
    $this->postJson('/v1/orders', cart($this->sale))->assertCreated();
    $this->getJson('/v1/me/orders')->assertUnauthorized();
    $this->asUser($me);
    $line = $this->getJson('/v1/me/orders')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
    $this->getJson("/v1/tracking/{$line['token']}")->assertOk()->assertJsonPath('reference', $line['reference']);
    $this->asStaff('support');
    $this->getJson('/v1/team/orders?q='.$line['reference'])->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.steps.0.actor', 'customer');
    $this->asStaff('catalog');
    $this->getJson('/v1/team/orders')->assertForbidden();
});

it('livre à un autre, au repère', function (): void {
    $landmark = Landmark::query()->where('name', 'Marché de Calavi')->sole();
    $token = $this->postJson('/v1/orders', cart($this->sale, ['mode' => 'delivery', 'place' => ['description' => 'Derrière le marché', 'landmark_id' => $landmark->id], 'receiver' => ['name' => 'Maman', 'phone' => '0197000001']]))->assertCreated()->json('tracking_token');
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('place', ['description' => 'Derrière le marché', 'landmark' => 'Marché de Calavi', 'has_position' => false])->assertJsonPath('receiver_name', 'Maman');
});
