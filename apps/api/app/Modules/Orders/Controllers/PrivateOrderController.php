<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Commande reçue en privé : la vendeuse la saisit, le client reçoit le lien pour payer.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Commands\PlaceOrder;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\Calendar;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Bus\CommandBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PrivateOrderController
{
    /**
     * Saisit la commande d'un client. Le lien part chez lui seul : il ouvre le code de remise, la vendeuse ne doit pas l'avoir.
     *
     * @status 201
     *
     * @response array{reference: string, reserved_until: string, total: int, sent_by: 'email'|'sms'}
     */
    public function store(Request $request, MyShop $mine, CommandBus $commands, TrackingLink $links, Messenger $messenger, string $id): JsonResponse
    {
        $data = $request->validate([
            'slot_id' => 'required|uuid', 'mode' => 'required|in:pickup,delivery',
            'items' => 'required|array|min:1|max:30', 'items.*.sale_dish_id' => 'required|uuid', 'items.*.quantity' => 'required|integer|between:1,100', 'items.*.option_ids' => 'array|max:60', 'items.*.option_ids.*' => 'uuid',
            'place' => 'nullable|array|required_if:mode,delivery', 'place.description' => 'nullable|required_if:mode,delivery|string|min:3|max:300', 'place.landmark_id' => 'nullable|uuid',
            'place.latitude' => 'nullable|required_with:place.longitude|numeric|between:6,13', 'place.longitude' => 'nullable|required_with:place.latitude|numeric|between:0.5,4',
            'customer' => 'required|array', 'customer.name' => 'required|string|min:2|max:80', 'customer.phone' => 'required|string|max:30', 'customer.email' => 'nullable|string|max:120',
        ]);
        $sale = Sale::query()->where('shop_id', $mine->get()->id)->findOrFail($id);
        /** @var Order $order */
        $order = $commands->dispatch(new PlaceOrder($sale->slug, $data['slot_id'], array_values($data['items']), $data['mode'], $data['place'] ?? [], $data['customer'], null, null, $mine->userId(), true));
        $messenger->reach($order->customer_email, $order->customer_phone, 'order_to_pay', ['shop' => $order->sale->shop->name, 'summary' => $order->summary(), 'amount' => number_format($order->total_amount, 0, ',', ' '), 'before' => Calendar::say($order->reserved_until ?? now()), 'url' => $links->url($order)], $order->id);

        return new JsonResponse(['reference' => $order->reference, 'reserved_until' => (string) $order->reserved_until?->toIso8601ZuluString(), 'total' => $order->total_amount, 'sent_by' => $order->customer_email === null ? 'sms' : 'email'], 201);
    }
}
