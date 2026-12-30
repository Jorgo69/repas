<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 10:07
 *
 * @ Description: Vitrine de l'accueil : catégories qui ont un plat à commander, et vendeuses ouvertes, les mieux notées d'abord.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Handlers;

use App\Modules\Content\Services\Photos;
use App\Modules\Sales\Queries\ShowcaseOf;
use App\Modules\Trust\Services\Ratings;
use App\Shared\Bus\Query;
use App\Shared\Bus\QueryHandler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ShowcaseOfHandler implements QueryHandler
{
    private const int LIMIT = 500;

    private const int SHOPS = 8;

    /** Une note compte comme si cinq avis moyens existaient déjà : un seul 5 sur 5 ne passe pas devant quarante bons avis. */
    private const int USUAL_COUNT = 5;

    private const float USUAL_SCORE = 3.5;

    public function __construct(private readonly Photos $photos, private readonly Ratings $ratings) {}

    /**
     * @param  ShowcaseOf  $query
     * @return array{categories: list<array<string, mixed>>, shops: list<array<string, mixed>>}
     */
    public function handle(Query $query): array
    {
        $rows = $this->rows($query->cityId);
        $photos = $this->photos->urlsOf(array_values($rows->flatMap(static fn (\stdClass $row): array => [$row->photo_id, $row->shop_photo_id])->filter()->unique()->all()));
        // Première photo visible d'un groupe de plats
        $first = static fn (Collection $dishes): ?array => $dishes->map(static fn (\stdClass $row): ?array => $photos[$row->photo_id] ?? null)->filter()->first();
        $ratings = $this->ratings->summaries(array_values($rows->pluck('shop_id')->unique()->all()));

        return [
            'categories' => array_values($rows->whereNotNull('category_name')->sortBy('category_position')->groupBy('category_id')->map(static fn (Collection $dishes): array => [
                'id' => $dishes->firstOrFail()->category_id, 'name' => $dishes->firstOrFail()->category_name, 'photo' => $first($dishes),
            ])->all()),
            'shops' => array_values($rows->groupBy('shop_id')->map(static fn (Collection $dishes, string $id): array => [
                'name' => $dishes->firstOrFail()->shop_name, 'slug' => $dishes->firstOrFail()->shop_slug, 'city' => $dishes->firstOrFail()->city,
                // Sans photo de boutique, son premier plat la représente
                'photo' => $photos[$dishes->firstOrFail()->shop_photo_id] ?? $first($dishes),
                'rating' => $ratings[$id] ?? null, 'dishes' => $dishes->unique('dish_id')->count(), 'closes_at' => CarbonImmutable::parse($dishes->min('closes_at'))->toIso8601ZuluString(),
            ])->sortByDesc(static fn (array $shop): float => self::weight($shop['rating']))->take(self::SHOPS)->all()),
        ];
    }

    /** @return Collection<int, \stdClass> plats des ventes ouvertes, dans l'ordre choisi par chaque vendeuse */
    private function rows(?string $cityId): Collection
    {
        return DB::table('sale_dishes')->join('sales', 'sales.id', '=', 'sale_id')->join('dishes', 'dishes.id', '=', 'sale_dishes.dish_id')
            ->join('shops', 'shops.id', '=', 'sales.shop_id')->join('cities', 'cities.id', '=', 'shops.city_id')
            ->leftJoin('categories', static fn ($join) => $join->on('categories.id', '=', 'dishes.category_id')->where('categories.status', 'active'))
            ->leftJoin('dish_templates', 'dish_templates.id', '=', 'dishes.template_id')
            ->where('sales.status', 'open')->where('closes_at', '>', now())->where('shops.status', 'approved')->where('shops.is_hidden', false)->where('dishes.status', 'active')
            // Un jour encore ouvert au moins, comme dans la recherche : jamais de catégorie qui mène à rien
            ->whereExists(static fn ($slot) => $slot->from('sale_slots')->whereColumn('sale_slots.sale_id', 'sales.id')->where('is_closed', false))
            ->when($cityId, static fn ($q, $id) => $q->where('shops.city_id', $id))
            ->orderBy('closes_at')->orderBy('sale_dishes.position')->limit(self::LIMIT)
            ->get(['sale_dishes.dish_id', 'dishes.category_id', 'categories.name as category_name', 'categories.position as category_position', DB::raw('coalesce(dishes.photo_file_id, dish_templates.photo_file_id) as photo_id'),
                'shops.id as shop_id', 'shops.name as shop_name', 'shops.slug as shop_slug', 'shops.photo_file_id as shop_photo_id', 'cities.name as city', 'closes_at']);
    }

    /** @param  array{average: float, count: int}|null  $rating */
    private static function weight(?array $rating): float
    {
        return $rating === null ? 0.0 : ($rating['average'] * $rating['count'] + self::USUAL_SCORE * self::USUAL_COUNT) / ($rating['count'] + self::USUAL_COUNT);
    }
}
