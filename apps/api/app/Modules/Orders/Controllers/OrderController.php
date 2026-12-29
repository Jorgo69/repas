<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Passer une commande et retrouver les siennes.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Orders\Commands\PlaceOrder;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderView;
use App\Modules\Orders\Services\TrackingLink;
use App\Shared\Bus\CommandBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class OrderController
{
    public function __construct(private readonly OrderView $view, private readonly TrackingLink $links) {}

    /**
     * Commande et réserve les plats, sans compte. Le total est recalculé ici.
     *
     * @status 201
     *
     * @response array{reference: string, tracking_token: string, status: 'to_pay', reserved_until: string, amounts: array{dishes: int, delivery: int, payment_fee: int, total: int}}
     */
    public function store(Request $request, CommandBus $commands): JsonResponse
    {
        $data = $request->validate([
            'sale_slug' => 'required|string|max:90', 'slot_id' => 'required|uuid', 'mode' => 'required|in:pickup,delivery', 'expected_total' => 'nullable|integer', 'accept_terms' => 'accepted',
            'items' => 'required|array|min:1|max:30', 'items.*.sale_dish_id' => 'required|uuid', 'items.*.quantity' => 'required|integer|between:1,100', 'items.*.option_ids' => 'array|max:60', 'items.*.option_ids.*' => 'uuid',
            'place' => 'nullable|array|required_if:mode,delivery', 'place.description' => 'nullable|required_if:mode,delivery|string|min:3|max:300', 'place.landmark_id' => 'nullable|uuid',
            'place.latitude' => 'nullable|required_with:place.longitude|numeric|between:6,13', 'place.longitude' => 'nullable|required_with:place.latitude|numeric|between:0.5,4',
            'customer' => 'required|array', 'customer.name' => 'required|string|min:2|max:80', 'customer.phone' => 'required|string|max:30', 'customer.email' => 'nullable|string|max:120',
            'receiver' => 'nullable|array', 'receiver.name' => 'required_with:receiver|string|min:2|max:80', 'receiver.phone' => 'required_with:receiver|string|max:30',
        ]);
        /** @var Order $order */
        $order = $commands->dispatch(new PlaceOrder($data['sale_slug'], $data['slot_id'], array_values($data['items']), $data['mode'], $data['place'] ?? [], $data['customer'], $data['receiver'] ?? null, $data['expected_total'] ?? null, Auth::guard('user')->user()?->getAuthIdentifier()));

        return new JsonResponse(['reference' => $order->reference, 'tracking_token' => $this->links->token($order->id), 'status' => 'to_pay', 'reserved_until' => $order->reserved_until?->toIso8601ZuluString(), 'amounts' => $this->view->amounts($order)], 201);
    }

    /**
     * Mes commandes, y compris celles passées sans compte avec mon numéro ou mon email.
     *
     * @response array{data: list<array{reference: string, token: string, status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', shop_name: string, summary: string, total: int, slot_starts_at: string}>}
     */
    public function mine(): JsonResponse
    {
        /** @var User $me */
        $me = Auth::user();
        // Son contact a été prouvé par un code : ses anciennes commandes sont bien à elle
        $orders = Order::query()->with(['items', 'slot', 'sale.shop'])->where(static fn ($query) => $query->where('user_id', $me->id)
            ->when($me->phone, static fn ($query, $phone) => $query->orWhere('customer_phone', $phone))->when($me->email, static fn ($query, $email) => $query->orWhere('customer_email', $email)))
            ->orderByDesc('created_at')->limit(50)->get();

        return new JsonResponse(['data' => $orders->map(fn (Order $order): array => $this->view->line($order))->all()]);
    }
}
