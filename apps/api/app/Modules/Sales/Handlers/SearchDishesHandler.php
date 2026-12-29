<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: « Cette semaine » : les plats rangés par jour de remise, toutes vendeuses confondues (décision 17).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Sales\Handlers;

use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Services\DishView;
use App\Modules\Places\Services\Distance;
use App\Modules\Sales\Queries\SearchDishes;
use App\Modules\Sales\Services\Calendar;
use App\Shared\Bus\Query;
use App\Shared\Bus\QueryHandler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SearchDishesHandler implements QueryHandler
{
    private const LIMIT = 200;

    public function __construct(private readonly DishView $view) {}

    /**
     * @param  SearchDishes  $query
     * @return array{exact: bool, days: list<array{date: string, dishes: list<array<string, mixed>>}>}
     */
    public function handle(Query $query): array
    {
        $rows = $this->rows($query, true);
        $exact = $rows !== [];
        // Rien trouvé : on montre ce qui se commande quand même dans cette ville
        if (! $exact && ($query->text !== '' || $query->day !== null || $query->categoryId !== null)) {
            $rows = $this->rows($query, false);
        }
        $views = $this->view->public(Dish::query()->findMany(array_unique(array_column($rows, 'dish_id'))));
        $days = [];
        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row->starts_at)->setTimezone(Calendar::ZONE)->toDateString();
            // Deux créneaux le même jour : une seule ligne
            $days[$date][$row->sale_dish_id] ??= [
                'sale_dish_id' => $row->sale_dish_id, 'sale_slug' => $row->sale_slug, 'name' => $views[$row->dish_id]['name'], 'photo' => $views[$row->dish_id]['photo'],
                'price' => (int) $row->price, 'left' => max(0, (int) $row->max_quantity - (int) $row->taken_quantity), 'shop_name' => $row->shop_name, 'shop_slug' => $row->shop_slug, 'city' => $row->city,
                'closes_at' => CarbonImmutable::parse($row->closes_at)->toIso8601ZuluString(), 'distance_m' => $this->distance($query->near, $row),
            ];
        }
        ksort($days);
        $list = [];
        foreach ($days as $date => $dishes) {
            $dishes = array_values($dishes);
            // Commandables d'abord, puis les plus proches, puis ce qui ferme bientôt
            usort($dishes, static fn (array $a, array $b): int => [$a['left'] === 0, $a['distance_m'] ?? PHP_INT_MAX, $a['closes_at']] <=> [$b['left'] === 0, $b['distance_m'] ?? PHP_INT_MAX, $b['closes_at']]);
            $list[] = ['date' => (string) $date, 'dishes' => $dishes];
        }

        return ['exact' => $exact, 'days' => $list];
    }

    /** @return list<\stdClass> */
    private function rows(SearchDishes $query, bool $filtered): array
    {
        $like = '%'.addcslashes(Str::lower(Str::ascii($query->text)), '%_\\').'%';
        $day = $filtered && $query->day !== null ? CarbonImmutable::parse($query->day, Calendar::ZONE) : null;

        return array_values(DB::table('sale_dishes')->join('sales', 'sales.id', '=', 'sale_id')->join('dishes', 'dishes.id', '=', 'sale_dishes.dish_id')
            ->join('shops', 'shops.id', '=', 'sales.shop_id')->join('cities', 'cities.id', '=', 'shops.city_id')->join('sale_slots', 'sale_slots.sale_id', '=', 'sales.id')
            ->leftJoin('landmarks', 'landmarks.id', '=', 'shops.landmark_id')
            ->where('sales.status', 'open')->where('closes_at', '>', now())->where('shops.status', 'approved')->where('shops.is_hidden', false)->where('dishes.status', 'active')
            ->when($query->cityId, static fn ($q, $id) => $q->where('shops.city_id', $id))
            ->when($filtered && $query->categoryId !== null, static fn ($q) => $q->where('dishes.category_id', $query->categoryId))
            ->when($filtered && $query->text !== '', static fn ($q) => $q->where(static fn ($or) => $or->where('dishes.search_name', 'like', $like)->orWhere('shops.search_name', 'like', $like)))
            ->when($day, static fn ($q, CarbonImmutable $day) => $q->whereBetween('sale_slots.starts_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()]))
            ->where('sale_slots.is_closed', false)->orderBy('sale_slots.starts_at')->orderBy('closes_at')->limit(self::LIMIT)
            ->get(['sale_dishes.id as sale_dish_id', 'sale_dishes.dish_id', 'sale_dishes.price', 'max_quantity', 'taken_quantity', 'sales.slug as sale_slug', 'closes_at', 'sale_slots.starts_at',
                'shops.name as shop_name', 'shops.slug as shop_slug', 'cities.name as city', DB::raw('coalesce(shops.latitude, landmarks.latitude) as lat'), DB::raw('coalesce(shops.longitude, landmarks.longitude) as lng')])->all());
    }

    /** @param  array{float, float}|null  $near */
    private function distance(?array $near, \stdClass $row): ?int
    {
        return $near === null || $row->lat === null ? null : Distance::rounded(Distance::meters($near[0], $near[1], (float) $row->lat, (float) $row->lng));
    }
}
