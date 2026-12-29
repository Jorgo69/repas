<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Page de suivi du client, par son lien secret.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Services\OrderView;
use App\Modules\Orders\Services\TrackingLink;
use Illuminate\Http\JsonResponse;

final class TrackingController
{
    /**
     * Où en est ma commande.
     *
     * @response array{reference: string, status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', reserved_until: string|null, sale_slug: string, closes_at: string, shop: array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null}, mode: 'pickup'|'delivery', slot: array{id: string, starts_at: string, ends_at: string}, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, amounts: array{dishes: int, delivery: int, payment_fee: int, total: int}, handover_code: string|null, pickup_place: array{description: string, landmark: string|null, latitude: float|null, longitude: float|null}|null, place: array{description: string, landmark: string|null, has_position: bool}|null, receiver_name: string|null, customer_name: string, payment_issue: 'late'|'double'|'amount'|null, steps: list<array{status: string, at: string}>}
     */
    public function show(TrackingLink $links, OrderView $view, string $token): JsonResponse
    {
        return new JsonResponse($view->tracking($links->find($token)));
    }
}
