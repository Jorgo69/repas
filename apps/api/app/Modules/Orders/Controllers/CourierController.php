<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Le livreur, par son lien : ses livraisons, de la plus proche à la plus loin.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Models\CourierLink;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CourierLinks;
use App\Modules\Orders\Services\DeliveryView;
use App\Modules\Orders\Services\Handover;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CourierController
{
    public function __construct(private readonly CourierLinks $links, private readonly OrderSteps $steps, private readonly Handover $handover) {}

    /**
     * Ses livraisons.
     *
     * @response array{courier_name: string, shop_name: string, expires_at: string, slots: list<array{id: string, starts_at: string, ends_at: string}>, deliveries: list<array{id: string, reference: string, status: 'paid'|'preparing'|'on_the_way'|'delivered'|'customer_absent', mode: 'delivery', slot_id: string, name: string, phone: string|null, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, place: array{description: string, landmark: string|null, latitude: float|null, longitude: float|null, is_exact: bool, distance_m: int}|null, problem: 'not_found'|'accident'|'other'|null}>}
     */
    public function show(DeliveryView $view, string $token): JsonResponse
    {
        $link = $this->links->find($token);
        $orders = $link->orders()->with(['items.options', 'landmark', 'slot'])->whereIn('status', CourierLinks::shown())->get()->sortBy([['slot.starts_at', 'asc'], ['distance_m', 'asc']]);
        $slots = $orders->pluck('slot')->unique('id')->values();

        return new JsonResponse([
            'courier_name' => $link->courier_name, 'shop_name' => $link->sale->shop->name, 'expires_at' => $link->expires_at->toIso8601ZuluString(),
            'slots' => $slots->map(static fn ($slot): array => ['id' => $slot->id, 'starts_at' => $slot->starts_at->toIso8601ZuluString(), 'ends_at' => $slot->ends_at->toIso8601ZuluString()])->all(),
            'deliveries' => array_values($orders->map(static fn (Order $order): array => $view->delivery($order))->all()),
        ]);
    }

    /**
     * Fait avancer une livraison : « Je pars », remise avec ou sans code, client absent.
     *
     * @response array{status: 'paid'|'preparing'|'on_the_way'|'delivered'|'customer_absent'}
     */
    public function act(Request $request, string $token, string $id, string $action): JsonResponse
    {
        $data = $request->validate(['code' => 'nullable|digits:4']);
        [$link, $order] = $this->order($token, $id);
        match ($action) {
            'start' => $this->handover->start($order, 'courier', $link->id),
            'handover' => $this->handover->finish($order, $data['code'] ?? null, 'courier', $link->id),
            default => $this->handover->absent($order, 'courier', $link->id),
        };

        return new JsonResponse(['status' => $order->status->value]);
    }

    /**
     * Signale un problème à la vendeuse, qui reprend la main.
     *
     * @response array{saved: true}
     */
    public function problem(Request $request, ShopAccess $shops, string $token, string $id): JsonResponse
    {
        $kind = $request->validate(['kind' => 'required|in:not_found,accident,other'])['kind'];
        [$link, $order] = $this->order($token, $id);
        if (! $order->status->isRunning()) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $order->update(['delivery_problem' => $kind]);
        $shops->tell($order->sale->shop, 'delivery_problem', ['courier' => $link->courier_name, 'reference' => $order->reference, 'name' => $order->receiver_name ?? $order->customer_name], $order->id.':'.$kind, '/ma-boutique/ventes/'.$order->sale_id.'/commandes');

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Demande sa position au client, par un message, une fois par commande.
     *
     * @response array{saved: true}
     */
    public function position(Messenger $messenger, TrackingLink $tracking, string $token, string $id): JsonResponse
    {
        [, $order] = $this->order($token, $id);
        if (! $order->status->isRunning() || $order->latitude !== null) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $messenger->reach($order->customer_email, $order->customer_phone, 'position_wanted', ['reference' => $order->reference, 'url' => $tracking->url($order)], $order->id);

        return new JsonResponse(['saved' => true]);
    }

    /** @return array{0: CourierLink, 1: Order} sa livraison, verrouillée */
    private function order(string $token, string $id): array
    {
        $link = $this->links->find($token);
        $order = $this->steps->lock($id);

        // Une commande reprise par la vendeuse n'est plus la sienne
        return $order->courier_link_id === $link->id ? [$link, $order] : throw new ApiException(ErrorCode::NotFound);
    }
}
