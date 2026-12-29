<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Ce que la vendeuse et le livreur voient d'une commande : rien de personnel une fois remise.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;

final class DeliveryView
{
    public function __construct(private readonly OrderView $orders) {}

    /** @return array<string, mixed> */
    public function delivery(Order $order): array
    {
        $running = $order->status->isRunning();
        $exact = $order->latitude !== null;

        return [
            'id' => $order->id, 'reference' => $order->reference, 'status' => $order->status->value, 'mode' => $order->mode, 'slot_id' => $order->slot_id,
            // La personne qui reçoit, si ce n'est pas celle qui a payé
            'name' => $order->receiver_name ?? $order->customer_name, 'phone' => $running ? ($order->receiver_phone ?? $order->customer_phone) : null,
            'items' => $this->orders->items($order), 'problem' => $order->delivery_problem,
            // Sans position, celle du repère : elle rapproche, l'indication trouve la porte
            'place' => $running && $order->mode === 'delivery' ? [
                'description' => (string) $order->place_description, 'landmark' => $order->landmark?->name, 'latitude' => $exact ? $order->latitude : $order->landmark?->latitude,
                'longitude' => $exact ? $order->longitude : $order->landmark?->longitude, 'is_exact' => $exact, 'distance_m' => (int) $order->distance_m,
            ] : null,
        ];
    }
}
