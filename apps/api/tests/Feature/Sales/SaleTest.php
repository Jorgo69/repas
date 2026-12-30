<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:34
 *
 * @ Description: Ventes : semaine type, horloge, pages publiques, recherche, image à partager.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Services\Photos;
use App\Modules\Identity\Models\User;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use App\Modules\Sales\Models\WeeklyPlan;
use App\Modules\Sales\Services\SaleClock;
use App\Modules\Shops\Models\Shop;
use App\Modules\Trust\Models\Rating;
use Database\Seeders\DemoReviews;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Jcupitt\Vips\Image;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->seed(StartSeeder::class);
    // Lundi 4 janvier 2027, 9 h au Bénin
    $this->travelTo('2027-01-04 08:00:00');
    $this->seller = $this->asUser();
    $city = City::query()->where('name', 'Cotonou')->sole();
    $this->postJson('/v1/my-shop', ['name' => 'Chez Afi', 'city_id' => $city->id, 'place_description' => 'Portail bleu', 'landmark_id' => Landmark::query()->where('name', 'Place de l’Étoile Rouge')->value('id')])->assertCreated();
    $this->shop = Shop::query()->sole();
    $this->shop->update(['status' => 'approved']);
    $photos = app(Photos::class);
    $file = $photos->store(photo(60), FilePurpose::Dish, $this->seller->id);
    $photos->prepareSizes($file, (string) $photos->source($file));
    $photos->publish($file);
    $this->dish = Dish::query()->create(['shop_id' => $this->shop->id, 'category_id' => Category::query()->value('id'), 'name' => 'Atassi pimenté', 'price' => 1500, 'photo_file_id' => $file->id, 'status' => 'active']);
    // Commandes du lundi 6 h au vendredi 18 h, remise samedi et dimanche
    $this->plan = [
        'name' => 'Atassi du week-end', 'opens_day' => 1, 'opens_time' => '06:00', 'closes_day' => 5, 'closes_time' => '18:00', 'allows_pickup' => true, 'allows_delivery' => true,
        'dishes' => [['dish_id' => $this->dish->id, 'price' => 1500, 'max_quantity' => 30, 'max_per_customer' => 5]],
        'slots' => [['days_after_closing' => 1, 'starts_time' => '12:00', 'ends_time' => '15:00'], ['days_after_closing' => 2, 'starts_time' => '12:00', 'ends_time' => '15:00']],
    ];
    $this->tick = fn () => app(SaleClock::class)->tick();
    $this->states = fn (): array => Sale::query()->orderBy('opens_at')->get()->map(fn (Sale $sale) => $sale->week_start.' '.$sale->status->value)->all();
});

it('ouvre et ferme seule, semaine après semaine', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->assertCreated();
    $sale = $this->getJson('/v1/my-shop/sales')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
    expect($sale)->toMatchArray(['status' => 'ready', 'opens_at' => '2027-01-04T05:00:00Z', 'closes_at' => '2027-01-08T17:00:00Z'])->and($sale['slots'][1]['starts_at'])->toBe('2027-01-10T11:00:00Z');
    // Pas encore ouverte : aucune page publique
    $this->getJson("/v1/sales/{$sale['slug']}")->assertNotFound();

    ($this->tick)();
    ($this->tick)();
    expect(($this->states)())->toBe(['2027-01-04 open', '2027-01-11 ready']);
    $this->getJson("/v1/sales/{$sale['slug']}")->assertOk()->assertJsonPath('state', 'open')->assertJsonPath('dishes.0.left', 30)->assertJsonPath('next_sale.slug', null);

    $this->travelTo('2027-01-08 17:00:00');
    // L'heure limite vaut même si l'horloge n'est pas encore passée
    $this->getJson("/v1/sales/{$sale['slug']}")->assertJsonPath('state', 'closed');
    ($this->tick)();
    expect(($this->states)()[0])->toBe('2027-01-04 closed');
    $this->travelTo('2027-01-10 14:01:00');
    ($this->tick)();
    expect(($this->states)())->toBe(['2027-01-04 done', '2027-01-11 ready'])->and(DB::table('messages_sent')->where('template', 'sale_tomorrow')->count())->toBe(1);
    // Serveur arrêté à l'heure d'ouverture : elle s'ouvre avec du retard
    $this->travelTo('2027-01-12 10:00:00');
    ($this->tick)();
    expect(($this->states)())->toBe(['2027-01-04 done', '2027-01-11 open', '2027-01-18 ready']);
});

it('n’ouvre pas une semaine sautée, et reprend seule', function (): void {
    $id = $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->assertCreated()->json('id');
    ($this->tick)();
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/skips", ['week_start' => '2027-01-12'])->assertUnprocessable();
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/skips", ['week_start' => '2027-01-04'])->assertConflict();
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/skips", ['week_start' => '2027-01-11'])->assertCreated();
    expect(($this->states)())->toBe(['2027-01-04 open', '2027-01-18 ready']);
    $this->getJson('/v1/my-shop/weekly-plans')->assertJsonPath('data.0.skips', ['2027-01-11']);
    $this->travelTo('2027-01-12 10:00:00');
    ($this->tick)();
    expect(($this->states)())->not->toContain('2027-01-11 open');

    // Elle change d'avis à temps
    $this->travelTo('2027-01-12 11:00:00');
    $this->deleteJson("/v1/my-shop/weekly-plans/{$id}/skips/2027-01-11")->assertOk();
    ($this->tick)();
    expect(($this->states)())->toContain('2027-01-11 open', '2027-01-18 ready');
});

it('se met en pause jusqu’à une date, puis reprend', function (): void {
    $id = $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->json('id');
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/pause", ['until' => '2027-01-04'])->assertUnprocessable();
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/pause", ['until' => '2027-01-20'])->assertOk();
    expect(($this->states)())->toBe([]);
    $this->travelTo('2027-01-19 12:00:00');
    ($this->tick)();
    expect(($this->states)())->toBe([]);
    $this->travelTo('2027-01-20 12:00:00');
    ($this->tick)();
    expect(($this->states)())->toBe(['2027-01-18 open', '2027-01-25 ready']);
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/pause")->assertOk();
    $this->postJson("/v1/my-shop/weekly-plans/{$id}/resume")->assertOk();
    expect(($this->states)())->toBe(['2027-01-18 open', '2027-01-25 ready']);
});

it('met la semaine en pause après deux ventes sans la voir', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    ($this->tick)();
    foreach (['2027-01-11 05:00:00', '2027-01-18 05:00:00'] as $time) {
        $this->travelTo($time);
        ($this->tick)();
    }
    // Vue le 4 janvier après la première ouverture : les deux suivantes se sont faites sans elle
    expect(collect(($this->states)())->last())->toBe('2027-01-25 ready');
    $this->travelTo('2027-01-25 05:00:00');
    ($this->tick)();
    expect(WeeklyPlan::query()->sole()->status)->toBe('paused')->and(DB::table('messages_sent')->where('template', 'plan_forgotten')->count())->toBe(1);
});

it('attend la validation du compte, et passe à la semaine suivante si elle tarde', function (): void {
    $this->shop->update(['status' => 'to_review']);
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->assertCreated();
    ($this->tick)();
    $id = Sale::query()->value('id');
    $this->postJson("/v1/my-shop/sales/{$id}/open")->assertConflict();
    $this->travelTo('2027-01-08 17:00:00');
    ($this->tick)();
    expect(($this->states)())->toBe(['2027-01-11 ready']);
    $this->shop->update(['status' => 'approved']);
    $this->postJson('/v1/my-shop/sales/'.Sale::query()->value('id').'/open')->assertOk();
    expect(($this->states)()[0])->toBe('2027-01-11 open');
});

it('garde un changement « seulement cette semaine »', function (): void {
    $id = $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->json('id');
    $sale = $this->getJson('/v1/my-shop/sales')->json('data.0');
    $this->patchJson("/v1/my-shop/sales/{$sale['id']}", ['dishes' => [['dish_id' => $this->dish->id, 'price' => 2000, 'max_quantity' => 10]]])->assertOk();
    $this->patchJson("/v1/my-shop/weekly-plans/{$id}", [...$this->plan, 'name' => 'Nouveau nom'])->assertOk();
    ($this->tick)();
    $prices = SaleDish::query()->join('sales', 'sales.id', '=', 'sale_id')->orderBy('opens_at')->pluck('price')->all();
    expect($prices)->toBe([2000, 1500]);
    // Ouverte : les dates sont figées, les quantités non, mais jamais sous ce qui est commandé
    $this->patchJson("/v1/my-shop/sales/{$sale['id']}", ['closes_at' => '2027-01-09T17:00:00Z', 'allows_pickup' => true, 'allows_delivery' => false, 'slots' => [['starts_at' => '2027-01-10T11:00:00Z', 'ends_at' => '2027-01-10T12:00:00Z']], 'dishes' => $this->plan['dishes']])->assertConflict();
    SaleDish::query()->where('sale_id', $sale['id'])->update(['taken_quantity' => 8]);
    $this->patchJson("/v1/my-shop/sales/{$sale['id']}", ['dishes' => [['dish_id' => $this->dish->id, 'price' => 2000, 'max_quantity' => 7]]])->assertUnprocessable()->assertJsonPath('error.fields', ['dishes.0.max_quantity' => 'Déjà 8 commandés.']);
    $this->patchJson("/v1/my-shop/sales/{$sale['id']}", ['dishes' => [['dish_id' => $this->dish->id, 'price' => 2000, 'max_quantity' => 8]]])->assertOk();
    $this->getJson("/v1/sales/{$sale['slug']}")->assertJsonPath('dishes.0.left', 0);
});

it('refuse des dates impossibles, un plat sans photo et une livraison sans lieu', function (): void {
    $bad = fn (array $change, string $field) => $this->postJson('/v1/my-shop/weekly-plans', [...$this->plan, ...$change])->assertUnprocessable()->assertJsonPath('error.code', 'invalid_fields')->assertJsonStructure(['error' => ['fields' => [$field]]]);
    $bad(['slots' => [['days_after_closing' => 0, 'starts_time' => '18:30', 'ends_time' => '20:00']]], 'slots.0.starts_at');
    $bad(['slots' => [['days_after_closing' => 1, 'starts_time' => '15:00', 'ends_time' => '12:00']]], 'slots.0.ends_at');
    $bad(['allows_pickup' => false, 'allows_delivery' => false], 'allows_pickup');
    $this->shop->update(['landmark_id' => null]);
    $bad([], 'allows_delivery');
    $this->dish->update(['photo_file_id' => null]);
    $bad(['allows_delivery' => false], 'dishes.0.dish_id');
    expect(WeeklyPlan::query()->count())->toBe(0);
});

it('vend une seule fois, puis demande de nouvelles dates si le compte n’est pas prêt', function (): void {
    $sale = ['closes_at' => '2027-01-04T12:00:00Z', 'allows_pickup' => true, 'allows_delivery' => false, 'dishes' => $this->plan['dishes'], 'slots' => [['starts_at' => '2027-01-04T18:00:00Z', 'ends_at' => '2027-01-04T20:00:00Z']]];
    $this->postJson('/v1/my-shop/sales', [...$sale, 'closes_at' => '2027-01-03T12:00:00Z'])->assertUnprocessable();
    $this->shop->update(['status' => 'to_review']);
    $id = $this->postJson('/v1/my-shop/sales', $sale)->assertCreated()->json('id');
    $this->travelTo('2027-01-04 12:00:00');
    ($this->tick)();
    expect(Sale::query()->sole()->status->value)->toBe('draft');
    $this->shop->update(['status' => 'approved']);
    $this->patchJson("/v1/my-shop/sales/{$id}", [...$sale, 'closes_at' => '2027-01-04T15:00:00Z'])->assertOk();
    $this->travel(1)->minutes();
    ($this->tick)();
    $this->postJson("/v1/my-shop/sales/{$id}/pause")->assertOk();
    $slug = Sale::query()->value('slug');
    $this->getJson("/v1/sales/{$slug}")->assertJsonPath('state', 'paused');
    $this->postJson("/v1/my-shop/sales/{$id}/open")->assertOk();
    $this->postJson("/v1/my-shop/sales/{$id}/cancel", ['reason' => 'Je suis malade'])->assertOk();
    $this->getJson("/v1/sales/{$slug}")->assertJsonPath('state', 'cancelled');
    $this->postJson("/v1/my-shop/sales/{$id}/open")->assertConflict();
});

it('ne touche jamais aux ventes d’une autre', function (): void {
    $plan = $this->postJson('/v1/my-shop/weekly-plans', $this->plan)->json('id');
    $sale = Sale::query()->value('id');
    $this->asUser();
    $this->postJson('/v1/my-shop', ['name' => 'Chez Awa', 'city_id' => $this->shop->city_id, 'place_description' => 'Portail vert'])->assertCreated();
    $this->patchJson("/v1/my-shop/weekly-plans/{$plan}", $this->plan)->assertUnprocessable();
    $this->postJson("/v1/my-shop/weekly-plans/{$plan}/pause")->assertNotFound();
    $this->postJson("/v1/my-shop/sales/{$sale}/cancel", ['reason' => 'Pour nuire'])->assertNotFound();
    $this->putJson("/v1/my-shop/sales/{$sale}/sold-out-options", ['option_ids' => []])->assertNotFound();
    $this->getJson('/v1/my-shop/sales')->assertJsonCount(0, 'data');
});

it('range les plats de la semaine par jour et trouve malgré les accents', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    $this->postJson('/v1/search')->assertOk()->assertJsonPath('days', []);
    ($this->tick)();
    $this->postJson('/v1/search')->assertJsonPath('exact', true)->assertJsonPath('days.*.date', ['2027-01-09', '2027-01-10'])->assertJsonPath('days.0.dishes.0.name', 'Atassi pimenté');
    $this->postJson('/v1/search', ['q' => 'PIMENTE', 'day' => '2027-01-10'])->assertJsonCount(1, 'days');
    $this->postJson('/v1/search', ['q' => 'afi', 'latitude' => 6.3556, 'longitude' => 2.4106])->assertJsonPath('days.0.dishes.0.distance_m', 2000);
    // Rien d'exact : on montre ce qui se commande quand même
    $this->postJson('/v1/search', ['q' => 'pizza'])->assertJsonPath('exact', false)->assertJsonCount(2, 'days');
    $this->postJson('/v1/search', ['q' => '%'])->assertJsonPath('exact', false);
    $this->getJson('/v1/shops/chez-afi')->assertOk()->assertJsonCount(1, 'sales')->assertJsonMissing(['place_description' => 'Portail bleu']);
    $this->shop->update(['is_hidden' => true]);
    $this->postJson('/v1/search')->assertJsonPath('days', []);
    $this->getJson('/v1/shops/chez-afi')->assertNotFound();
});

it('montre en vitrine les catégories et les vendeuses qui prennent des commandes', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    $this->getJson('/v1/showcase')->assertOk()->assertExactJson(['categories' => [], 'shops' => []]);
    ($this->tick)();
    $page = $this->getJson('/v1/showcase')->assertOk()->assertJsonCount(1, 'categories')->assertJsonPath('categories.0.name', $this->dish->category->name)
        ->assertJsonPath('shops.0.slug', 'chez-afi')->assertJsonPath('shops.0.rating', null)->assertJsonPath('shops.0.dishes', 1)->assertJsonPath('shops.0.closes_at', '2027-01-08T17:00:00Z')->assertJsonMissing(['place_description' => 'Portail bleu']);
    // Sans photo de boutique, celle du plat
    expect($page->json('shops.0.photo'))->toBe($page->json('categories.0.photo'))->not->toBeNull();
    // La catégorie mène bien à ses plats
    $this->postJson('/v1/search', ['category_id' => $page->json('categories.0.id')])->assertJsonPath('exact', true);
    $this->getJson('/v1/showcase?city_id='.City::query()->where('name', 'Abomey-Calavi')->value('id'))->assertJsonPath('shops', []);
    $this->getJson('/v1/showcase?city_id=x')->assertUnprocessable();
    $this->travelTo('2027-01-08 17:00:00');
    $this->getJson('/v1/showcase')->assertJsonPath('categories', []);
});

it('place les vendeuses les mieux notées d’abord, sans se laisser tromper par un seul avis', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    ($this->tick)();
    $sale = Sale::query()->where('status', 'open')->sole();
    $copy = function (string $name) use ($sale): Shop {
        $shop = Shop::query()->create([...$this->shop->only(['city_id', 'place_description', 'landmark_id']), 'user_id' => User::query()->create(['name' => $name, 'phone' => '+22901'.random_int(10_000_000, 99_999_999), 'status' => 'active'])->id, 'name' => $name, 'slug' => Str::slug($name), 'status' => 'approved']);
        $dish = Dish::query()->create([...$this->dish->only(['category_id', 'name', 'price', 'photo_file_id']), 'status' => 'active', 'shop_id' => $shop->id]);
        $new = Sale::query()->create([...$sale->only(['opens_at', 'opened_at', 'closes_at', 'allows_pickup', 'allows_delivery']), 'status' => 'open', 'shop_id' => $shop->id, 'slug' => $shop->slug.'-1']);
        $new->slots()->create(['starts_at' => '2027-01-09 11:00:00', 'ends_at' => '2027-01-09 14:00:00']);
        $new->dishes()->create(['dish_id' => $dish->id, 'price' => 1500, 'max_quantity' => 5, 'position' => 0]);

        return $shop;
    };
    $copy('Sans avis');
    $single = $copy('Un seul avis');
    DemoReviews::of($this->shop);
    // Un de ses avis passe à l'autre : 5 sur 5 pour un seul avis, contre 4,7 pour trois
    Rating::query()->where('score', 5)->firstOrFail()->update(['shop_id' => $single->id]);
    $this->getJson('/v1/showcase')->assertJsonPath('shops.*.name', ['Chez Afi', 'Un seul avis', 'Sans avis']);
});

it('donne le prix de livraison sans situer la boutique', function (): void {
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    ($this->tick)();
    $slug = Sale::query()->whereNotNull('opened_at')->value('slug');
    $this->postJson('/v1/delivery-quotes', ['sale_slug' => $slug, 'latitude' => 6.3556, 'longitude' => 2.4106])->assertOk()->assertExactJson(['price' => 500, 'distance_m' => 2000]);
    $this->postJson('/v1/delivery-quotes', ['sale_slug' => $slug, 'landmark_id' => Landmark::query()->where('name', 'Marché de Calavi')->value('id')])->assertJsonPath('price', 1800);
    $this->postJson('/v1/delivery-quotes', ['sale_slug' => $slug, 'latitude' => 7.2, 'longitude' => 2.4])->assertJsonPath('price', null);
    $this->postJson('/v1/delivery-quotes', ['sale_slug' => $slug])->assertUnprocessable();
});

it('dessine l’image à partager et grise une option épuisée', function (): void {
    $this->patchJson("/v1/my-shop/dishes/{$this->dish->id}", ['name' => 'Riz & <b>sauce</b>', 'option_groups' => [['name' => 'Protéine', 'min_choices' => 1, 'max_choices' => 1, 'options' => [['name' => 'Poisson', 'extra_price' => 0], ['name' => 'Œuf', 'extra_price' => 0]]]]])->assertOk();
    $this->postJson('/v1/my-shop/weekly-plans', $this->plan);
    ($this->tick)();
    $sale = Sale::query()->whereNotNull('opened_at')->sole();
    // Sans nos en-têtes : c'est WhatsApp qui la lit
    foreach (['status' => [1080, 1920], 'link' => [1200, 630]] as $format => $size) {
        $image = $this->call('GET', "/v1/sales/{$sale->slug}/image/{$format}")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $read = Image::newFromBuffer($image->getContent());
        expect([$read->width, $read->height])->toBe($size)->and(strlen($image->getContent()))->toBeLessThan(400_000);
    }
    $fish = DB::table('options')->where('name', 'Poisson')->value('id');
    $this->putJson("/v1/my-shop/sales/{$sale->id}/sold-out-options", ['option_ids' => [$fish]])->assertOk();
    $this->getJson("/v1/sales/{$sale->slug}")->assertJsonPath('dishes.0.option_groups.0.options.*.sold_out', [true, false]);
});
