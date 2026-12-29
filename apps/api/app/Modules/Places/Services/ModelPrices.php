<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Prix modèles de livraison en vigueur dans une ville (décision 16).
 */

declare(strict_types=1);

namespace App\Modules\Places\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ModelPrices
{
    /**
     * Paliers valables maintenant, du plus proche au plus loin.
     *
     * @return list<array{max_distance_m: int, price: int}>
     */
    public function of(string $cityId): array
    {
        $rows = DB::select('SELECT DISTINCT ON (max_distance_m) max_distance_m, price FROM delivery_tiers WHERE city_id = ? AND applies_from <= ? ORDER BY max_distance_m, applies_from DESC', [$cityId, CarbonImmutable::now()]);
        $tiers = [];
        foreach ($rows as $row) {
            if ($row->price !== null) {
                $tiers[] = ['max_distance_m' => (int) $row->max_distance_m, 'price' => (int) $row->price];
            }
        }

        return $tiers;
    }

    /**
     * Remplace les paliers d'une ville. Les anciens restent en base, avec leur date.
     *
     * @param  list<array{max_distance_m: int, price: int}>  $tiers
     */
    public function replace(string $cityId, array $tiers, ?string $staffId): void
    {
        $wanted = array_column($tiers, 'price', 'max_distance_m');
        $current = array_column($this->of($cityId), 'price', 'max_distance_m');
        $now = CarbonImmutable::now();
        // Un palier absent de la nouvelle liste est arrêté : prix vide
        foreach ($wanted + array_fill_keys(array_keys($current), null) as $distance => $price) {
            if (! array_key_exists($distance, $current) || $current[$distance] !== $price) {
                DB::table('delivery_tiers')->insert(['id' => (string) Str::uuid7(), 'city_id' => $cityId, 'max_distance_m' => $distance, 'price' => $price, 'applies_from' => $now, 'staff_id' => $staffId, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
