<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Payer une commande depuis sa page de suivi.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Modules\Identity\Services\Consents;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\Payments;
use App\Shared\Errors\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentController
{
    public function __construct(private readonly TrackingLink $links, private readonly Payments $payments) {}

    /**
     * Lance ou relance le paiement. Sans adresse : la commande est déjà payée. Saisie par la vendeuse : le client accepte d'abord les conditions.
     *
     * @status 201
     *
     * @response array{url: string|null}
     */
    public function store(Request $request, Consents $consents, string $token): JsonResponse
    {
        $accepts = $request->validate(['accept_terms' => 'nullable|boolean'])['accept_terms'] ?? false;
        $order = $this->links->find($token);
        if ($order->mustAccept()) {
            $accepts ? $consents->accept('client_terms', null, $order->id) : throw ApiException::field('accept_terms', 'Acceptez les conditions pour payer.');
        }

        return new JsonResponse(['url' => $this->payments->start($order)], 201);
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
