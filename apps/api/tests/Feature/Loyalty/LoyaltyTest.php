<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Fidélité : suivre, « Prévenez-moi », commande reçue en privé, recommander.
 */

declare(strict_types=1);

use App\Modules\Loyalty\Jobs\TellFollowers;
use App\Modules\Loyalty\Services\Follows;
use App\Modules\Loyalty\Services\WaitingList;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderClock;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Sales\Services\SaleClock;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->travelTo('2027-01-06 09:00:00');
    $this->shop = shop();
    $this->sent = fn (string $template): int => DB::table('messages_sent')->where('template', $template)->count();
    // Lien écrit dans le dernier email reçu
    $this->link = function (string $pattern): string {
        $body = collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($sent) => $sent->getOriginalMessage()->getTextBody())->last(fn ($text) => preg_match($pattern, $text) === 1);
        preg_match($pattern, (string) $body, $found);

        return $found[1];
    };
    $this->follow = function (string $email): string {
        $this->postJson("/v1/shops/{$this->shop->slug}/followers", ['email' => $email])->assertCreated();

        return ($this->link)('#/abonnement/confirmer/(\S+)#');
    };
});

it('écrit une seule fois à chaque abonné confirmé quand la vente ouvre', function (): void {
    $yes = ($this->follow)('Afi@Example.test');
    ($this->follow)('jamais-confirme@example.test');
    $gone = ($this->follow)('parti@example.test');
    foreach ([$yes, $yes, $gone] as $token) {
        $this->postJson('/v1/follows/confirm', ['token' => $token])->assertOk()->assertJsonPath('slug', $this->shop->slug);
    }
    // Déjà abonné : même réponse, aucun nouvel email
    $this->postJson("/v1/shops/{$this->shop->slug}/followers", ['email' => 'afi@example.test'])->assertCreated();
    expect(($this->sent)('follow_confirm'))->toBe(3);

    $sale = openSale($this->shop);
    $sale->update(['status' => 'ready', 'opened_at' => null]);
    app(SaleClock::class)->tick();
    expect(($this->sent)('sale_opened'))->toBe(2);
    $this->postJson('/v1/follows/stop', ['token' => ($this->link)('#/abonnement/arreter/(\S+)#')])->assertOk();
    // La même vente rejouée n'écrit à personne une seconde fois
    TellFollowers::dispatch($sale->id);
    expect(($this->sent)('sale_opened'))->toBe(2);

    $this->asUser($this->shop->user);
    $this->getJson('/v1/my-shop/followers')->assertExactJson(['count' => 1]);
    // Un nouveau client arrêté ne reçoit pas la vente suivante
    $next = openSale($this->shop);
    TellFollowers::dispatch($next->id);
    expect(($this->sent)('sale_opened'))->toBe(3);
});

it('ne réabonne personne avec un vieux lien', function (): void {
    $token = ($this->follow)('afi@example.test');
    $this->postJson('/v1/follows/confirm', ['token' => $token])->assertOk();
    $id = explode('.', $token)[0];
    $stop = basename(app(Follows::class)->stopUrl($id));
    $this->postJson('/v1/follows/stop', ['token' => $stop])->assertOk();
    $this->postJson('/v1/follows/stop', ['token' => $stop])->assertOk();
    $this->postJson('/v1/follows/confirm', ['token' => $token])->assertNotFound();
    $this->postJson('/v1/follows/stop', ['token' => $token])->assertNotFound();
    $this->postJson('/v1/follows/confirm', ['token' => 'nimporte'])->assertNotFound();
    $this->postJson('/v1/follows/confirm', ['token' => ($this->follow)('afi@example.test')])->assertOk();
});

it('refuse un numéro et limite les emails vers un inconnu', function (): void {
    $ask = fn (string $email) => $this->postJson("/v1/shops/{$this->shop->slug}/followers", ['email' => $email]);
    $ask('0197112233')->assertUnprocessable();
    foreach (range(1, 5) as $i) {
        $ask('victime@example.test')->assertCreated();
    }
    $ask('victime@example.test')->assertStatus(429);
    expect(($this->sent)('follow_confirm'))->toBe(1);
    $this->shop->update(['status' => 'suspended']);
    $ask('autre@example.test')->assertNotFound();
});

it('prévient dès qu’une portion se libère', function (): void {
    $sale = openSale($this->shop, 1);
    $dish = $sale->dishes->first()->id;
    $wait = fn () => $this->postJson("/v1/sale-dishes/{$dish}/waiting-list", ['email' => 'afi@example.test']);
    $wait()->assertConflict()->assertJsonPath('error.message', 'Il en reste. Commandez-le maintenant.');
    $this->postJson('/v1/orders', cart($sale))->assertCreated();
    $wait()->assertCreated();
    $wait()->assertCreated();
    app(WaitingList::class)->tick();
    expect(($this->sent)('dish_back'))->toBe(0);
    // Jamais payée : la portion revient
    $this->travel(11)->minutes();
    app(OrderClock::class)->tick();
    app(WaitingList::class)->tick();
    app(WaitingList::class)->tick();
    expect(($this->sent)('dish_back'))->toBe(1);
    $this->postJson('/v1/orders', cart($sale))->assertCreated();
    $wait()->assertCreated();
    $this->travel(3)->days();
    $wait()->assertConflict();
    app(WaitingList::class)->tick();
    expect(($this->sent)('dish_back'))->toBe(1);
});

it('envoie le lien au client seul, qui accepte puis paie', function (): void {
    $sale = openSale($this->shop);
    ['slot_id' => $slot, 'items' => $items] = cart($sale);
    $body = ['slot_id' => $slot, 'mode' => 'pickup', 'items' => $items, 'customer' => ['name' => 'Maman Lola', 'phone' => '0197112233']];
    $this->asUser();
    $this->postJson("/v1/my-shop/sales/{$sale->id}/orders", $body)->assertNotFound();
    $this->asUser($this->shop->user);
    $answer = $this->postJson("/v1/my-shop/sales/{$sale->id}/orders", $body)->assertCreated()->assertJsonPath('sent_by', 'sms')->assertJsonPath('reserved_until', '2027-01-06T11:00:00Z');
    $order = Order::query()->sole();
    $token = app(TrackingLink::class)->token($order->id);
    // Le lien ouvre le code de remise : la vendeuse ne le voit jamais
    expect($answer->getContent())->not->toContain($token)->and($order->user_id)->toBeNull()->and(DB::table('consents')->where('order_id', $order->id)->count())->toBe(0);

    $this->asGuest();
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('must_accept', true);
    $this->postJson("/v1/tracking/{$token}/payments")->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['accept_terms']]]);
    $url = $this->postJson("/v1/tracking/{$token}/payments", ['accept_terms' => true])->assertCreated()->json('url');
    $this->postJson("/v1/tracking/{$token}/payments")->assertCreated();
    $this->postJson('/v1/simulated-payments/'.basename($url), ['result' => 'approved'])->assertOk();
    $this->postJson("/v1/tracking/{$token}/payment-check")->assertJsonPath('status', 'paid');
    $this->getJson("/v1/tracking/{$token}")->assertJsonPath('must_accept', false);
});

it('recommande les mêmes plats dans la vente ouverte', function (): void {
    $sale = openSale($this->shop);
    $token = paidOrder($sale);
    $show = fn () => $this->getJson("/v1/tracking/{$token}")->assertOk();
    $show()->assertJsonPath('reorder', null);
    $sale->update(['status' => 'done']);
    Order::query()->update(['status' => 'delivered', 'delivered_at' => now()]);
    $show()->assertJsonPath('reorder', null);

    // Semaine suivante : le même plat, à un nouveau prix
    $next = openSale($this->shop);
    $next->dishes->first()->update(['dish_id' => $sale->dishes->first()->dish_id]);
    $line = $sale->dishes->first();
    $option = $line->dish->groups->first()->options->first();
    $show()->assertJsonPath('reorder.slug', $next->slug)->assertJsonPath('reorder.items.0.sale_dish_id', $next->dishes->first()->id)->assertJsonPath('reorder.items.0.option_ids', [$option->id])->assertJsonPath('reorder.is_partial', false);
    DB::table('sale_sold_out_options')->insert(['sale_id' => $next->id, 'option_id' => $option->id]);
    $show()->assertJsonPath('reorder', null);
});
