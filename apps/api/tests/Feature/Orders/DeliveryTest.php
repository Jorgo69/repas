<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Cuisiner, confier, livrer : code, sans code, absent, lien coupé, argent libéré.
 */

declare(strict_types=1);

use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\HandoverClock;
use App\Modules\Places\Models\Landmark;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sale = openSale($this->shop, 20);
    $this->far = ['mode' => 'delivery', 'place' => ['description' => 'Derrière le marché', 'landmark_id' => Landmark::query()->where('name', 'Marché de Calavi')->value('id')]];
    $this->near = ['mode' => 'delivery', 'place' => ['description' => 'Portail vert', 'latitude' => 6.3700, 'longitude' => 2.4100]];
    $this->code = fn (string $token): string => (string) $this->getJson("/v1/tracking/{$token}")->json('handover_code');
    $this->id = fn (string $token): string => Order::query()->where('reference', $this->getJson("/v1/tracking/{$token}")->json('reference'))->sole()->id;
    $this->money = fn (): array => app(Ledger::class)->shopBalances($this->shop->id);
    // Confie des commandes et rend le secret du lien
    $this->entrust = function (array $ids): string {
        $this->asUser($this->shop->user);
        $url = $this->postJson("/v1/my-shop/sales/{$this->sale->id}/courier-links", ['courier_name' => 'Rodrigue', 'courier_phone' => '0197000009', 'order_ids' => $ids])->assertCreated()->json('url');
        $this->asGuest();

        return basename($url);
    };
});

it('cuisine, confie, livre avec et sans GPS, et libère l’argent avec le code', function (): void {
    [$far, $near] = [paidOrder($this->sale, $this->far), paidOrder($this->sale, $this->near)];
    $this->asUser($this->shop->user);
    $slot = $this->sale->slots->first()->id;
    $this->postJson("/v1/my-shop/sales/{$this->sale->id}/start-cooking", ['slot_id' => $slot])->assertOk()->assertJsonPath('count', 2);
    $orders = $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertOk()->assertJsonCount(2, 'orders')->assertJsonPath('orders.0.status', 'preparing')->json('orders');
    $courier = ($this->entrust)(array_column($orders, 'id'));

    // Le plus proche d'abord ; sans position, celle du repère
    $seen = $this->getJson("/v1/courier/{$courier}")->assertOk()->assertJsonPath('deliveries.0.place.is_exact', true)->assertJsonPath('deliveries.1.place.landmark', 'Marché de Calavi')->assertJsonPath('deliveries.1.place.is_exact', false);
    expect($seen->json('deliveries.1.place.latitude'))->toBeFloat()->and($seen->getContent())->not->toContain($this->shop->user->phone)->not->toContain(($this->code)($far));

    [$nearId, $farId] = array_column($seen->json('deliveries'), 'id');
    $this->postJson("/v1/courier/{$courier}/orders/{$nearId}/start")->assertOk()->assertJsonPath('status', 'on_the_way');
    $this->postJson("/v1/courier/{$courier}/orders/{$nearId}/start")->assertOk();
    expect(DB::table('messages_sent')->where('template', 'order_on_the_way')->count())->toBe(1)->and(($this->money)()['available'])->toBe(0);
    // Le téléphone renvoie la même remise au retour du réseau : comptée une fois
    foreach ([1, 2] as $try) {
        $this->postJson("/v1/courier/{$courier}/orders/{$nearId}/handover", ['code' => ($this->code)($near) ?: '0000'])->assertOk()->assertJsonPath('status', 'delivered');
    }
    $share = Order::query()->findOrFail($nearId)->shop_amount;
    expect(($this->money)()['available'])->toBe($share)->and(DB::table('money_moves')->where('reason', 'delivery')->count())->toBe(1);
    // Remis : plus d'adresse ni de numéro
    $this->getJson("/v1/courier/{$courier}")->assertJsonPath('deliveries.0.phone', null)->assertJsonPath('deliveries.0.place', null);

    // Celui sans GPS donne sa position après coup, au même prix
    $before = Order::query()->findOrFail($farId)->total_amount;
    $this->postJson("/v1/courier/{$courier}/orders/{$farId}/position-request")->assertOk();
    $this->putJson("/v1/tracking/{$far}/position", ['latitude' => 6.45, 'longitude' => 2.35])->assertOk();
    $this->getJson("/v1/courier/{$courier}")->assertJsonPath('deliveries.1.place.is_exact', true);
    expect(Order::query()->findOrFail($farId)->total_amount)->toBe($before);
    $this->postJson("/v1/courier/{$courier}/orders/{$farId}/position-request")->assertConflict();
});

it('bloque le code après cinq essais, et la vendeuse débloque', function (): void {
    $token = paidOrder($this->sale, $this->near);
    [$id, $code] = [($this->id)($token), ($this->code)($token)];
    $courier = ($this->entrust)([$id]);
    $wrong = $code === '1111' ? '2222' : '1111';
    $try = fn (string $value) => $this->postJson("/v1/courier/{$courier}/orders/{$id}/handover", ['code' => $value]);
    foreach (range(1, 5) as $i) {
        $try($wrong)->assertUnprocessable()->assertJsonPath('error.code', 'wrong_code');
    }
    $try($code)->assertStatus(429);
    $this->asUser($this->shop->user);
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertJsonPath('orders.0.code_blocked', true);
    foreach ([200, 200, 429] as $status) {
        $this->postJson("/v1/my-shop/orders/{$id}/unblock-code")->assertStatus($status);
    }
    $try($code)->assertOk();
});

it('attend un jour sans code ou client absent, et pas avant le jour prévu', function (): void {
    [$first, $second] = [paidOrder($this->sale, $this->near), paidOrder($this->sale)];
    [$a, $b] = [($this->id)($first), ($this->id)($second)];
    $this->asUser($this->shop->user);
    $this->postJson("/v1/my-shop/orders/{$a}/handover")->assertConflict();
    $this->postJson("/v1/my-shop/orders/{$a}/absent")->assertConflict();
    $this->travelTo('2027-01-09 12:00:00');
    $this->asUser($this->shop->user);
    $this->postJson("/v1/my-shop/orders/{$b}/ready")->assertOk()->assertJsonPath('status', 'ready_for_pickup');
    $this->postJson("/v1/my-shop/orders/{$b}/handover")->assertOk();
    $this->postJson("/v1/my-shop/orders/{$a}/ready")->assertConflict();
    $this->postJson("/v1/my-shop/orders/{$a}/absent")->assertOk();
    app(HandoverClock::class)->tick();
    expect(($this->money)()['available'])->toBe(0);
    $this->travel(24)->hours();
    app(HandoverClock::class)->tick();
    app(HandoverClock::class)->tick();
    expect(($this->money)())->toBe(['pending' => 0, 'available' => (int) Order::query()->sum('shop_amount'), 'requested' => 0]);
    // L'absent revient chercher son plat : rien n'est payé deux fois
    $this->asUser($this->shop->user);
    $code = ($this->code)($first);
    $this->postJson("/v1/my-shop/orders/{$a}/handover", ['code' => $code])->assertOk();
    expect(DB::table('money_moves')->where('reason', 'delivery')->count())->toBe(2);
});

it('coupe un lien, l’éteint, et reprend une livraison', function (): void {
    [$x, $y] = [($this->id)(paidOrder($this->sale, $this->near)), ($this->id)(paidOrder($this->sale, $this->near))];
    $one = ($this->entrust)([$x, $y]);
    $two = ($this->entrust)([$y]);
    // La commande est passée au second livreur
    $this->postJson("/v1/courier/{$one}/orders/{$y}/start")->assertNotFound();
    $this->postJson("/v1/courier/{$two}/orders/{$y}/problem", ['kind' => 'accident'])->assertOk();
    expect(DB::table('messages_sent')->where('template', 'delivery_problem')->count())->toBe(1);
    $this->asUser($this->shop->user);
    $list = $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertJsonCount(2, 'couriers')->assertJsonPath('orders.1.problem', 'accident');
    $this->deleteJson('/v1/my-shop/courier-links/'.$list->json('couriers.0.id'))->assertOk();
    $this->getJson("/v1/courier/{$one}")->assertStatus(410);
    expect(Order::query()->findOrFail($x)->courier_link_id)->toBeNull();
    $this->travelTo('2027-01-10 09:00:00');
    $this->getJson("/v1/courier/{$two}")->assertStatus(410);
    $this->getJson('/v1/courier/au-hasard')->assertNotFound();
});

it('ne montre rien à une autre vendeuse', function (): void {
    $id = ($this->id)(paidOrder($this->sale, $this->near));
    $this->asUser(shop('Chez Bella', 'bella@example.test')->user);
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertNotFound();
    $this->postJson("/v1/my-shop/orders/{$id}/handover")->assertNotFound();
    $this->postJson("/v1/my-shop/sales/{$this->sale->id}/courier-links", ['courier_name' => 'Rodrigue', 'order_ids' => [$id]])->assertNotFound();
});

it('demande un appel, rappelle les plats oubliés et efface les positions', function (): void {
    $token = paidOrder($this->sale, $this->near);
    $id = ($this->id)($token);
    $this->postJson("/v1/tracking/{$token}/call-request")->assertOk();
    $this->asUser($this->shop->user);
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertJsonPath('orders.0.call_requested', true);
    $this->postJson("/v1/my-shop/orders/{$id}/called")->assertOk();
    $this->getJson("/v1/my-shop/sales/{$this->sale->id}/orders")->assertJsonPath('orders.0.call_requested', false);
    $this->travelTo('2027-01-09 13:30:00');
    app(HandoverClock::class)->tick();
    app(HandoverClock::class)->tick();
    expect(DB::table('messages_sent')->where('template', 'orders_left')->count())->toBe(1);
    $code = ($this->code)($token);
    $this->asUser($this->shop->user);
    $this->postJson("/v1/my-shop/orders/{$id}/handover", ['code' => $code])->assertOk();
    $this->travel(31)->days();
    app(HandoverClock::class)->tick();
    expect(Order::query()->findOrFail($id)->latitude)->toBeNull();
    $this->putJson("/v1/tracking/{$token}/position", ['latitude' => 6.4, 'longitude' => 2.4])->assertConflict();
    $this->postJson("/v1/tracking/{$token}/call-request")->assertConflict();
});
