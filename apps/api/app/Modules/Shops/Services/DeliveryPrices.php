<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Prix de livraison d'une boutique : nos modèles ou les siens, selon la distance (décision 16).
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Places\Services\ModelPrices;
use App\Modules\Shops\Models\Shop;
use Illuminate\Support\Facades\DB;

final class DeliveryPrices
{
    public function __construct(private readonly ModelPrices $models) {}

    /**
     * Paliers appliqués par cette boutique, sans dépasser sa distance maximum.
     *
     * @return list<array{max_distance_m: int, price: int}>
     */
    public function of(Shop $shop): array
    {
        $tiers = $shop->delivery_prices === 'own' ? $this->own($shop) : $this->models->of($shop->city_id);
        $limit = $shop->max_delivery_distance_m;
        if ($limit === null) {
            return $tiers;
        }
        $kept = [];
        foreach ($tiers as $tier) {
            $kept[] = ['max_distance_m' => min($tier['max_distance_m'], $limit), 'price' => $tier['price']];
            // Ce palier couvre déjà sa limite : les suivants iraient trop loin
            if ($tier['max_distance_m'] >= $limit) {
                break;
            }
        }

        return $kept;
    }

    /** Prix pour une distance ; rien si c'est trop loin. */
    public function price(Shop $shop, int $meters): ?int
    {
        foreach ($this->of($shop) as $tier) {
            if ($meters <= $tier['max_distance_m']) {
                return $tier['price'];
            }
        }

        return null;
    }

    /**
     * Paliers propres à la boutique.
     *
     * @return list<array{max_distance_m: int, price: int}>
     */
    public function own(Shop $shop): array
    {
        $rows = DB::table('shop_delivery_tiers')->where('shop_id', $shop->id)->orderBy('max_distance_m')->get()->all();

        return array_values(array_map(static fn ($row): array => ['max_distance_m' => (int) $row->max_distance_m, 'price' => (int) $row->price], $rows));
    }

    /**
     * Met ses propres prix.
     *
     * @param  list<array{max_distance_m: int, price: int}>  $tiers
     */
    public function useOwn(Shop $shop, array $tiers): void
    {
        DB::transaction(function () use ($shop, $tiers): void {
            DB::table('shop_delivery_tiers')->where('shop_id', $shop->id)->delete();
            DB::table('shop_delivery_tiers')->insert(array_map(static fn (array $tier): array => ['shop_id' => $shop->id, ...$tier], $tiers));
            $shop->update(['delivery_prices' => 'own']);
        });
    }

    /**
     * Point de départ des livraisons : le GPS, sinon le repère.
     *
     * @return array{float, float}|null
     */
    public function origin(Shop $shop): ?array
    {
        if ($shop->latitude !== null && $shop->longitude !== null) {
            return [$shop->latitude, $shop->longitude];
        }

        return $shop->landmark === null ? null : [$shop->landmark->latitude, $shop->landmark->longitude];
    }
}
