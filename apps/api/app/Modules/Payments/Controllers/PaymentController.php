<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Payer une commande depuis sa page de suivi.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\Payments;
use Illuminate\Http\JsonResponse;

final class PaymentController
{
    public function __construct(private readonly TrackingLink $links, private readonly Payments $payments) {}

    /**
     * Lance ou relance le paiement. Sans adresse : la commande est déjà payée.
     *
     * @status 201
     *
     * @response array{url: string|null}
     */
    public function store(string $token): JsonResponse
    {
        return new JsonResponse(['url' => $this->payments->start($this->links->find($token))], 201);
    }

    /**
     * Relit le paiement chez l'agrégateur, au retour du client.
     *
     * @response array{status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled'}
     */
    public function check(string $token): JsonResponse
    {
        $order = $this->links->find($token);
        $payment = Payment::query()->where('order_id', $order->id)->where('status', PaymentStatus::Started)->latest()->first();
        if ($payment !== null) {
            $this->payments->refresh($payment);
        }

        return new JsonResponse(['status' => $order->refresh()->status->value]);
    }
}
