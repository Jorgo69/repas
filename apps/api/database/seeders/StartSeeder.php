<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Données de départ, aussi en ligne : villes, repères, prix modèles, catégories, plats modèles. Peut être relancé : ne remplace rien.
 */

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Enums\CategoryStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\DishTemplate;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Services\ModelPrices;
use Illuminate\Database\Seeder;

final class StartSeeder extends Seeder
{
    /** Positions relevées sur une carte, à vérifier sur place avant l'ouverture. */
    private const LANDMARKS = [
        'Cotonou' => [
            ['Place de l’Étoile Rouge', 6.3733, 2.4106], ['Marché Dantokpa', 6.3722, 2.4333], ['Aéroport de Cadjèhoun', 6.3573, 2.3844], ['Stade de l’Amitié, Kouhounou', 6.3756, 2.3853],
            ['Marché Saint-Michel', 6.3667, 2.4236], ['Carrefour Vêdoko', 6.3789, 2.3928], ['Marché de Fidjrossè', 6.3561, 2.3619], ['Carrefour Sainte-Rita', 6.3781, 2.4069],
            ['Hôpital CNHU', 6.3536, 2.4181], ['Marché Gbégamey', 6.3639, 2.4094], ['Carrefour Akpakpa PK3', 6.3683, 2.4578], ['Carrefour Agla', 6.3772, 2.3692],
        ],
        'Abomey-Calavi' => [
            ['Université d’Abomey-Calavi', 6.4147, 2.3409], ['Carrefour Godomey', 6.3861, 2.3469], ['Marché de Godomey', 6.3914, 2.3436], ['Carrefour IITA', 6.4206, 2.3322], ['Carrefour Kpota', 6.4419, 2.3508], ['Marché de Calavi', 6.4489, 2.3556],
        ],
    ];

    private const TIERS = [[3000, 500], [6000, 800], [10000, 1200], [15000, 1800]];

    private const CATEGORIES = ['Atassi et riz', 'Pâtes et akassa', 'Haricots et beignets', 'Grillades', 'Sauces', 'Petit déjeuner', 'Desserts', 'Boissons'];

    /** Nom, catégorie, prix conseillé, puis groupes : nom, minimum, maximum, choix et suppléments. */
    private const TEMPLATES = [
        ['Atassi', 'Atassi et riz', 1000, [['Protéine', 1, 3, ['Poisson frit' => 0, 'Œuf' => 0, 'Fromage peulh' => 200, 'Poulet' => 500]], ['Accompagnements', 0, 3, ['Gari' => 0, 'Alloco' => 200, 'Avocat' => 200]], ['À retirer', 0, 3, ['Sans piment' => 0, 'Sans oignon' => 0]]]],
        ['Riz au gras', 'Atassi et riz', 1500, [['Protéine', 1, 2, ['Poisson' => 0, 'Poulet' => 300, 'Viande de bœuf' => 300]], ['À retirer', 0, 2, ['Sans piment' => 0]]]],
        ['Amiwo poulet', 'Pâtes et akassa', 2500, [['Poulet', 1, 1, ['Poulet bicyclette' => 500, 'Poulet de chair' => 0]], ['À retirer', 0, 2, ['Sans piment' => 0]]]],
        ['Akassa poisson', 'Pâtes et akassa', 1500, [['Poisson', 1, 1, ['Poisson frit' => 0, 'Poisson braisé' => 300]]]],
        ['Igname pilée', 'Pâtes et akassa', 2000, [['Sauce', 1, 1, ['Sauce arachide' => 0, 'Sauce graine' => 0, 'Sauce légumes' => 0]], ['Protéine', 1, 2, ['Fromage peulh' => 0, 'Viande de bœuf' => 300, 'Agouti' => 1500]]]],
        ['Abobo', 'Haricots et beignets', 800, [['Accompagnements', 0, 2, ['Gari' => 0, 'Poisson frit' => 300]]]],
        ['Poulet braisé', 'Grillades', 3500, [['Morceau', 1, 1, ['Demi-poulet' => 0, 'Poulet entier' => 3500]], ['Accompagnements', 0, 3, ['Frites' => 500, 'Alloco' => 500, 'Akassa' => 200]]]],
        ['Poisson braisé', 'Grillades', 3000, [['Accompagnements', 0, 3, ['Alloco' => 500, 'Akassa' => 200, 'Attiéké' => 500]]]],
        ['Attiéké poisson', 'Atassi et riz', 1500, [['Poisson', 1, 1, ['Thon frit' => 0, 'Carpe braisée' => 1000]]]],
    ];

    /** Ajoute seulement ce qui manque. */
    public function run(ModelPrices $prices): void
    {
        foreach (self::LANDMARKS as $name => $landmarks) {
            $city = City::query()->firstOrCreate(['name' => $name], ['is_open' => true]);
            foreach ($landmarks as [$label, $latitude, $longitude]) {
                Landmark::query()->firstOrCreate(['city_id' => $city->id, 'name' => $label], ['latitude' => $latitude, 'longitude' => $longitude]);
            }
            if ($prices->of($city->id) === []) {
                $prices->replace($city->id, array_map(static fn (array $tier): array => ['max_distance_m' => $tier[0], 'price' => $tier[1]], self::TIERS), null);
            }
        }
        foreach (self::CATEGORIES as $position => $name) {
            Category::query()->firstOrCreate(['name' => $name], ['position' => $position, 'status' => CategoryStatus::Active]);
        }
        $categories = Category::query()->pluck('id', 'name');
        foreach (self::TEMPLATES as [$name, $category, $price, $groups]) {
            DishTemplate::query()->firstOrCreate(['name' => $name], ['category_id' => $categories[$category], 'suggested_price' => $price, 'option_groups' => array_map(static fn (array $group): array => [
                'name' => $group[0], 'min_choices' => $group[1], 'max_choices' => $group[2],
                'options' => array_map(static fn (string $option, int $extra): array => ['name' => $option, 'extra_price' => $extra], array_keys($group[3]), $group[3]),
            ], $groups)]);
        }
    }
}
