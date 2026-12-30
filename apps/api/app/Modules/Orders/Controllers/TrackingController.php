<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Page de suivi du client, par son lien secret.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\OrderView;
use App\Modules\Orders\Services\Reorder;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Shops\Services\ShopAccess;
use App\Modules\Trust\Services\ClaimView;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TrackingController
{
    /**
     * Où en est ma commande.
     *
     * @response array{reference: string, status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', reserved_until: string|null, sale_slug: string, closes_at: string, shop: array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null}, mode: 'pickup'|'delivery', slot: array{id: string, starts_at: string, ends_at: string}, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>, id: string, sale_dish_id: string, option_ids: list<string>}>, amounts: array{dishes: int, delivery: int, payment_fee: int, total: int}, can_cancel: bool, cancel_refund: int|null, can_change: bool, cancel_reason: string|null, date_change: array{starts_at: string, ends_at: string, reason: string, answer_before: string}|null, handover_code: string|null, pickup_place: array{description: string, landmark: string|null, latitude: float|null, longitude: float|null}|null, place: array{description: string, landmark: string|null, has_position: bool}|null, receiver_name: string|null, customer_name: string, payment_issue: 'late'|'double'|'amount'|null, refunds: list<array{amount: int, is_sent: bool}>, call_requested: bool, steps: list<array{status: string, at: string}>, claim: array{type: 'not_received'|'missing'|'different'|'bad_quality'|'food_poisoning', status: 'reported'|'to_decide'|'accepted'|'refused', outcome: 'refund'|'new_dish'|null, refund_amount: int|null, shop_answer: string|null, decision_reason: string|null}|null, claim_types: list<'not_received'|'missing'|'different'|'bad_quality'|'food_poisoning'>, rating: array{score: int, comment: string|null, reply: string|null}|null, can_rate: bool, must_accept: bool, reorder: array{slug: string, items: list<array{sale_dish_id: string, quantity: int, option_ids: list<string>}>, is_partial: bool}|null}
     */
    public function show(TrackingLink $links, OrderView $view, ClaimView $trust, Reorder $reorder, string $token): JsonResponse
    {
        $order = $links->find($token);

        return new JsonResponse([
            ...$view->tracking($order), ...$trust->tracking($order), 'must_accept' => $order->mustAccept(),
            // Utile seulement quand cette commande est finie
            'reorder' => in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::CustomerAbsent], true) ? $reorder->of($order) : null,
        ]);
    }

    /**
     * Ajoute sa position après avoir payé. Le prix ne change pas.
     *
     * @response array{saved: true}
     */
    public function position(Request $request, TrackingLink $links, OrderSteps $steps, string $token): JsonResponse
    {
        $data = $request->validate(['latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180']);
        $order = $steps->lock($links->find($token)->id);
        if ($order->mode !== 'delivery' || ! $order->status->isRunning()) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $order->update($data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Demande à être appelé par la vendeuse, dont le numéro reste privé.
     *
     * @response array{saved: true}
     */
    public function callRequest(TrackingLink $links, OrderSteps $steps, ShopAccess $shops, string $token): JsonResponse
    {
        $order = $steps->lock($links->find($token)->id);
        if (! $order->status->isRunning()) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $order->update(['call_requested_at' => now()]);
        $shops->tell($order->sale->shop, 'call_wanted', ['name' => $order->customer_name, 'reference' => $order->reference], $order->id, '/ma-boutique/ventes/'.$order->sale_id.'/commandes');

        return new JsonResponse(['saved' => true]);
    }
}
