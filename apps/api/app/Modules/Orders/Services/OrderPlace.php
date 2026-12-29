<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Lieu et prix d'une livraison, pour une commande neuve ou modifiée.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Services\Distance;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Services\DeliveryPrices;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;

final class OrderPlace
{
    public function __construct(private readonly DeliveryPrices $prices) {}

    /**
     * Calcule le prix et ce qu'il faut garder du lieu.
     *
     * @param  array{description?: string|null, landmark_id?: string|null, latitude?: float|null, longitude?: float|null}  $place
     * @return array{price: int, values: array<string, mixed>}
     *
     * @throws ApiException 422 pas de livraison, lieu inconnu ou trop loin
     */
    public function read(Sale $sale, array $place): array
    {
        $from = $this->prices->origin($sale->shop);
        if (! $sale->allows_delivery || $from === null) {
            throw ApiException::field('mode', 'Cette vente ne propose que le retrait.');
        }
        $landmark = isset($place['landmark_id']) ? Landmark::query()->where('is_active', true)->find($place['landmark_id']) : null;
        // Le GPS passe avant le repère : il est plus juste
        $to = isset($place['latitude'], $place['longitude']) ? [(float) $place['latitude'], (float) $place['longitude']] : ($landmark === null ? null : [$landmark->latitude, $landmark->longitude]);
        if ($to === null) {
            throw ApiException::field('place.landmark_id', 'Donnez votre position ou un repère proche.');
        }
        $meters = Distance::meters($from[0], $from[1], $to[0], $to[1]);
        $price = $this->prices->price($sale->shop, $meters) ?? throw new ApiException(ErrorCode::TooFar);

        return ['price' => $price, 'values' => ['place_description' => trim((string) ($place['description'] ?? '')), 'landmark_id' => $landmark?->id, 'latitude' => $place['latitude'] ?? null, 'longitude' => $place['longitude'] ?? null, 'distance_m' => $meters]];
    }
}
