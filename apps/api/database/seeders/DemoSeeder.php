<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:11
 *
 * @ Description: Données d'essai inventées : 5 vendeuses validées, 30 plats en photo et une vente ouverte chacune. Jamais en ligne.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Services\Photos;
use App\Modules\Identity\Models\User;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Remplit une base locale pour essayer les écrans comme un vrai client. */
final class DemoSeeder extends Seeder
{
    /** Vendeuse, puis ses six plats : prix et photo. */
    private const array SHOPS = [
        'Chez Afi' => ['Atassi' => [1000, 'atassi'], 'Riz au gras, aileron' => [1500, 'riz-au-gras'], 'Akassa poisson' => [1500, 'akassa-poisson'], 'Pâte et sauce poisson' => [1500, 'pate-poisson'], 'Aloko' => [600, 'aloko'], 'Jus de bissap' => [300, 'jus-de-bissap']],
        'Maman Bénédicte' => ['Igname pilée' => [2000, 'igname-pilee'], 'Pâte noire aux légumes' => [1300, 'pate-noire'], 'Piron et poisson' => [1800, 'piron-poisson'], 'Haricots à l’huile rouge' => [700, 'haricots'], 'Igname frite et ata' => [600, 'igname-frite'], 'Jus d’ananas' => [500, 'jus-d-ananas']],
        'La Table de Rachelle' => ['Aloko et poisson braisé' => [3000, 'aloko-poisson'], 'Riz aux légumes' => [2000, 'riz-legumes'], 'Poulet sauce tomate' => [2500, 'poulet-sauce-tomate'], 'Salade composée' => [1500, 'salade-composee'], 'Frites' => [700, 'frites'], 'Jus de bissap' => [400, 'jus-de-bissap']],
        'Délices de Calavi' => ['Abobo et gari' => [700, 'abobo'], 'Ablo et poisson' => [1500, 'ablo-poisson'], 'Pâte et sauce légumes' => [1300, 'pate-legumes'], 'Atassi poisson' => [1500, 'atassi-poisson'], 'Bouillie et beignets' => [500, 'bouillie-beignets'], 'Jus d’ananas' => [500, 'jus-d-ananas']],
        'Cuisine Sika' => ['Igname pilée, sauce arachide' => [2000, 'igname-pilee-arachide'], 'Wokoli, sauce arachide' => [1500, 'wokoli-arachide'], 'Igname pilée, sauce tchayo' => [2200, 'igname-pilee-tchayo'], 'Atassi' => [1000, 'atassi'], 'Aloko' => [600, 'aloko'], 'Jus de bissap' => [300, 'jus-de-bissap']],
    ];

    /** Catégorie de chaque photo de plat, pour que l'accueil montre une vraie vitrine. */
    private const array KINDS = [
        'Atassi et riz' => ['atassi', 'riz-au-gras', 'atassi-poisson', 'riz-legumes'],
        'Pâtes et akassa' => ['akassa-poisson', 'pate-poisson', 'pate-noire', 'pate-legumes', 'igname-pilee', 'igname-pilee-arachide', 'igname-pilee-tchayo', 'piron-poisson', 'wokoli-arachide', 'ablo-poisson'],
        'Haricots et beignets' => ['haricots', 'abobo', 'aloko', 'frites', 'igname-frite'],
        'Grillades' => ['aloko-poisson'],
        'Sauces' => ['poulet-sauce-tomate'],
        'Petit déjeuner' => ['bouillie-beignets'],
        'Boissons' => ['jus-de-bissap', 'jus-d-ananas'],
        'Salades' => ['salade-composee'],
    ];

    /** Jours de livraison de chaque vendeuse, comptés depuis aujourd'hui : toutes ne livrent pas les mêmes jours. */
    private const array DAYS = [[3, 4], [3, 5], [4, 5], [3, 6], [4, 6]];

    public function __construct(private readonly Photos $photos) {}

    /** Crée tout, sans rien envoyer à personne. */
    public function run(): void
    {
        $city = City::query()->where('name', 'Cotonou')->sole();
        $landmark = Landmark::query()->where('name', 'Place de l’Étoile Rouge')->sole();
        Category::query()->firstOrCreate(['name' => 'Salades'], ['position' => 8, 'status' => 'active']);
        $names = Category::query()->pluck('id', 'name');
        $categories = [];
        foreach (self::KINDS as $kind => $photos) {
            $categories += array_fill_keys($photos, $names[$kind]);
        }
        $number = 0;
        foreach (self::SHOPS as $name => $dishes) {
            $number++;
            $user = User::query()->create(['name' => $name, 'phone' => "+229016100000{$number}", 'status' => 'active']);
            $shop = Shop::query()->create(['user_id' => $user->id, 'name' => $name, 'slug' => Str::slug($name), 'city_id' => $city->id, 'place_description' => 'Portail bleu, en face de la pharmacie', 'landmark_id' => $landmark->id, 'status' => 'approved']);
            PayoutAccount::query()->create(['shop_id' => $shop->id, 'network' => 'mtn', 'phone_encrypted' => '+22901610000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'phone_last4' => str_pad((string) $number, 4, '0', STR_PAD_LEFT), 'holder_name' => 'Vendeuse d’essai', 'usable_from' => now()->subHour(), 'is_default' => true]);
            // Une vente ouverte, livrée deux jours, de 12 h à 15 h au Bénin
            $sale = Sale::query()->create(['shop_id' => $shop->id, 'slug' => "essai-{$number}", 'opens_at' => now()->subHour(), 'opened_at' => now()->subHour(), // La dernière ferme demain matin : l'accueil doit savoir dire « Bientôt fermé »
                'closes_at' => $number === 5 ? now()->addHours(20)->startOfHour() : now()->addDays(2)->setTime(17, 0), 'allows_pickup' => true, 'allows_delivery' => true, 'status' => 'open']);
            foreach (self::DAYS[$number - 1] as $days) {
                $sale->slots()->create(['starts_at' => now()->addDays($days)->setTime(11, 0), 'ends_at' => now()->addDays($days)->setTime(14, 0)]);
            }
            foreach (array_keys($dishes) as $position => $dish) {
                $this->dish($shop, $sale, $categories[$dishes[$dish][1]], $dish, $dishes[$dish], $position);
            }
            DemoReviews::of($shop);
        }
    }

    /**
     * Un plat, avec les choix propres à sa vendeuse.
     *
     * @param  array{int, string}  $offer  prix et photo
     */
    private function dish(Shop $shop, Sale $sale, string $categoryId, string $name, array $offer, int $position): void
    {
        [$price, $photo] = $offer;
        $dish = Dish::query()->create(['shop_id' => $shop->id, 'category_id' => $categoryId, 'name' => $name, 'price' => $price, 'status' => 'active', 'photo_file_id' => $this->photo($photo, $shop->user_id)]);
        $rank = 0;
        foreach (DemoChoices::of($shop->name, $name) as $title => [$min, $max, $options]) {
            $group = $dish->groups()->create(['name' => $title, 'min_choices' => $min, 'max_choices' => $max, 'position' => $rank++, 'is_archived' => false]);
            foreach (array_keys($options) as $place => $option) {
                $group->options()->create(['name' => $option, 'extra_price' => $options[$option], 'position' => $place, 'is_archived' => false]);
            }
        }
        $sale->dishes()->create(['dish_id' => $dish->id, 'price' => $price, 'max_quantity' => 20 + 10 * $position, 'max_per_customer' => $position === 1 ? 2 : null, 'position' => $position]);
    }

    /** Publie une photo du dossier par le même chemin qu'une vraie, sans attendre le contrôle : elle a été choisie à la main. */
    private function photo(string $name, string $userId): string
    {
        $upload = new UploadedFile(__DIR__."/photos/{$name}.webp", "{$name}.webp", 'image/webp', null, true);
        $file = $this->photos->store($upload, FilePurpose::Dish, $userId);
        $this->photos->prepareSizes($file, (string) $this->photos->source($file));
        $this->photos->publish($file);

        return $file->id;
    }
}
