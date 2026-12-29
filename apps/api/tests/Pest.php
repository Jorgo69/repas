<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Réglages communs des tests : base remise à zéro à chaque test Feature.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:28
 */

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Identity\Models\User;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\SaleBuilder;
use App\Modules\Shops\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Jcupitt\Vips\Image;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/** Dessine une photo différente selon la graine, avec une position GPS factice cachée dedans. */
function photo(int $seed = 1, int $width = 1200, int $height = 900): UploadedFile
{
    // Quelques taches de gris, étirées : assez de formes pour avoir une empreinte
    $jpeg = Image::gaussnoise(12, 9, ['seed' => $seed, 'mean' => 128, 'sigma' => 60])->resize($width / 12, ['vscale' => $height / 9])->cast('uchar')->writeToBuffer('.jpg[Q=92]');
    // Commentaire JPEG : tout ce qui n'est pas l'image doit disparaître
    $hidden = 'GPS 6.3703,2.3912';

    return UploadedFile::fake()->createWithContent('photo.jpg', substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($hidden) + 2).$hidden.substr($jpeg, 2).'<?php echo 1;');
}

/** Boutique validée à Cotonou, au repère de l'Étoile Rouge. */
function shop(string $name = 'Chez Afi', ?string $email = 'afi@example.test'): Shop
{
    $user = User::query()->create(['name' => 'Afi', 'phone' => '+22901'.random_int(97000000, 97999999), 'email' => $email, 'status' => 'active']);

    return Shop::query()->create([
        'user_id' => $user->id, 'name' => $name, 'slug' => Str::slug($name), 'city_id' => City::query()->where('name', 'Cotonou')->value('id'), 'place_description' => 'Portail bleu',
        'landmark_id' => Landmark::query()->where('name', 'Place de l’Étoile Rouge')->value('id'), 'status' => 'approved',
    ]);
}

/** Vente ouverte d'un Atassi à 2 000 F, à composer, avec tant de portions. */
function openSale(Shop $shop, int $portions = 10, ?int $perCustomer = null): Sale
{
    $dish = Dish::query()->create(['shop_id' => $shop->id, 'category_id' => Category::query()->value('id'), 'name' => 'Atassi', 'price' => 2000, 'status' => 'active']);
    $group = $dish->groups()->create(['name' => 'Protéine', 'min_choices' => 1, 'max_choices' => 2, 'position' => 0, 'is_archived' => false]);
    foreach (['Poisson' => 0, 'Poulet' => 500] as $name => $extra) {
        $group->options()->create(['name' => $name, 'extra_price' => $extra, 'position' => $extra, 'is_archived' => false]);
    }
    $sale = Sale::query()->create(['shop_id' => $shop->id, 'slug' => app(SaleBuilder::class)->slug($shop), 'opens_at' => now()->subDay(), 'opened_at' => now()->subDay(), 'closes_at' => now()->addDays(2), 'allows_pickup' => true, 'allows_delivery' => true, 'status' => 'open']);
    $sale->dishes()->create(['dish_id' => $dish->id, 'price' => 2000, 'max_quantity' => $portions, 'max_per_customer' => $perCustomer, 'position' => 0]);
    $sale->slots()->create(['starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(3)]);

    return $sale->refresh();
}

/** Contenu d'une commande de cette vente, prêt à envoyer. */
function cart(Sale $sale, array $change = []): array
{
    $line = $sale->dishes->firstOrFail();

    return [
        'sale_slug' => $sale->slug, 'slot_id' => $sale->slots->firstOrFail()->id, 'mode' => 'pickup', 'accept_terms' => true,
        'items' => [['sale_dish_id' => $line->id, 'quantity' => 1, 'option_ids' => [$line->dish->groups->firstOrFail()->options->firstOrFail()->id]]],
        'customer' => ['name' => 'Koffi', 'phone' => '0197'.random_int(100000, 999999), 'email' => 'koffi'.random_int(1, 999999).'@example.test'], ...$change,
    ];
}

/** Commande passée et payée par la fausse page de paiement. Rend son lien de suivi. */
function paidOrder(Sale $sale, array $change = []): string
{
    $token = test()->postJson('/v1/orders', cart($sale, $change))->assertCreated()->json('tracking_token');
    $url = (string) test()->postJson("/v1/tracking/{$token}/payments")->assertCreated()->json('url');
    test()->postJson('/v1/simulated-payments/'.basename($url), ['result' => 'approved'])->assertOk();
    test()->postJson("/v1/tracking/{$token}/payment-check")->assertJsonPath('status', 'paid');

    return $token;
}
