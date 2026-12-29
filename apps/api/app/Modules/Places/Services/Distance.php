<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Distance en ligne droite entre deux points, et sa forme arrondie pour le public.
 */

declare(strict_types=1);

namespace App\Modules\Places\Services;

final class Distance
{
    private const EARTH_RADIUS_M = 6_371_000;

    /** Mètres entre deux points. */
    public static function meters(float $fromLat, float $fromLng, float $toLat, float $toLng): int
    {
        $a = sin(deg2rad($toLat - $fromLat) / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin(deg2rad($toLng - $fromLng) / 2) ** 2;

        return (int) round(2 * self::EARTH_RADIUS_M * asin(min(1, sqrt($a))));
    }

    /** Au demi-kilomètre : le public ne peut pas retrouver une maison. */
    public static function rounded(int $meters): int
    {
        return (int) (max(1, round($meters / 500)) * 500);
    }
}
