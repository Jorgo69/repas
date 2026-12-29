<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:11
 *
 * @ Description: Données d'essai inventées : 5 vendeuses validées, 30 plats composés et une vente ouverte chacune. Jamais en ligne.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Identity\Models\User;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Remplit une base locale pour essayer les écrans comme un vrai client. */
final class DemoSeeder extends Seeder
{
    /** Vendeuse, puis ses six plats et leurs prix. */
    private const array SHOPS = [
        'Chez Afi' => ['Atassi' => 1000, 'Riz au gras' => 1200, 'Akassa poisson' => 1500, 'Pâte rouge' => 1500, 'Salade avocat' => 800, 'Jus de bissap' => 300],
        'Maman Bénédicte' => ['Igname pilée' => 2000, 'Sauce arachide' => 1500, 'Télibo' => 1300, 'Monyo poulet' => 2500, 'Aloko' => 600, 'Jus de gingembre' => 400],
        'La Table de Rachelle' => ['Couscous poulet' => 2500, 'Spaghetti' => 1200, 'Riz cantonais' => 2000, 'Poulet braisé' => 3000, 'Frites' => 700, 'Yaourt' => 500],
        'Délices de Calavi' => ['Abobo' => 700, 'Gari foto' => 1000, 'Poisson braisé' => 3500, 'Attiéké' => 1800, 'Beignets' => 300, 'Jus d’ananas' => 500],
        'Cuisine Sika' => ['Gbégiri' => 1200, 'Amiwo poulet' => 2200, 'Sauce gombo' => 1500, 'Wassa wassa' => 1000, 'Haricots' => 800, 'Citronnade' => 300],
    ];

    /** Crée tout, sans rien envoyer à personne. */
    public function run(): void
    {
        $city = City::query()->where('name', 'Cotonou')->sole();
        $landmark = Landmark::query()->where('name', 'Place de l’Étoile Rouge')->sole();
        $category = Category::query()->orderBy('position')->firstOrFail();
        $number = 0;
        foreach (self::SHOPS as $name => $dishes) {
            $number++;
            $user = User::query()->create(['name' => $name, 'phone' => "+229016100000{$number}", 'status' => 'active']);
            $shop = Shop::query()->create(['user_id' => $user->id, 'name' => $name, 'slug' => Str::slug($name), 'city_id' => $city->id, 'place_description' => 'Portail bleu, en face de la pharmacie', 'landmark_id' => $landmark->id, 'status' => 'approved']);
            PayoutAccount::query()->create(['shop_id' => $shop->id, 'network' => 'mtn', 'phone_encrypted' => '+22901610000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'phone_last4' => str_pad((string) $number, 4, '0', STR_PAD_LEFT), 'holder_name' => 'Vendeuse d’essai', 'usable_from' => now()->subHour(), 'is_default' => true]);
            // Une vente ouverte, livrée dans trois et quatre jours, de 12 h à 15 h au Bénin
            $sale = Sale::query()->create(['shop_id' => $shop->id, 'slug' => "essai-{$number}", 'opens_at' => now()->subHour(), 'opened_at' => now()->subHour(), 'closes_at' => now()->addDays(2)->setTime(17, 0), 'allows_pickup' => true, 'allows_delivery' => true, 'status' => 'open']);
            foreach ([3, 4] as $days) {
                $sale->slots()->create(['starts_at' => now()->addDays($days)->setTime(11, 0), 'ends_at' => now()->addDays($days)->setTime(14, 0)]);
            }
            foreach (array_keys($dishes) as $position => $dish) {
                $this->dish($shop, $sale, $category, $dish, $dishes[$dish], $position);
            }
        }
    }

    /** Un plat à composer : une protéine obligatoire, des suppléments au choix. */
    private function dish(Shop $shop, Sale $sale, Category $category, string $name, int $price, int $position): void
    {
        $dish = Dish::query()->create(['shop_id' => $shop->id, 'category_id' => $category->id, 'name' => $name, 'price' => $price, 'status' => 'active']);
        if ($position < 4) {
            foreach (['Protéine' => [1, 1, ['Œuf' => 0, 'Poisson' => 300, 'Poulet' => 500]], 'En plus' => [0, 2, ['Avocat' => 200, 'Piment' => 0, 'Alloco' => 200]]] as $title => [$min, $max, $options]) {
                $group = $dish->groups()->create(['name' => $title, 'min_choices' => $min, 'max_choices' => $max, 'position' => $min ? 0 : 1, 'is_archived' => false]);
                foreach (array_keys($options) as $rank => $option) {
                    $group->options()->create(['name' => $option, 'extra_price' => $options[$option], 'position' => $rank, 'is_archived' => false]);
                }
            }
        }
        $sale->dishes()->create(['dish_id' => $dish->id, 'price' => $price, 'max_quantity' => 20 + 10 * $position, 'max_per_customer' => $position === 1 ? 2 : null, 'position' => $position]);
    }
}
