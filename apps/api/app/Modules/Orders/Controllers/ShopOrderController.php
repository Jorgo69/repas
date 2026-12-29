<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: La vendeuse : ses commandes, la cuisine et la remise.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\CourierLink;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CourierLinks;
use App\Modules\Orders\Services\DeliveryView;
use App\Modules\Orders\Services\Handover;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ShopOrderController
{
    public function __construct(private readonly MyShop $mine, private readonly OrderSteps $steps, private readonly Handover $handover) {}

    /**
     * Commandes payées d'une vente, et ses livreurs. Le téléphone en tire le total à cuisiner et les étiquettes, même sans réseau.
     *
     * @response array{orders: list<array{id: string, reference: string, status: 'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', mode: 'pickup'|'delivery', slot_id: string, name: string, phone: string|null, customer_name: string, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, place: array{description: string, landmark: string|null, latitude: float|null, longitude: float|null, is_exact: bool, distance_m: int}|null, problem: 'not_found'|'accident'|'other'|null, courier_link_id: string|null, shop_amount: int, call_requested: bool, code_blocked: bool, date_pending: bool}>, couriers: list<array{id: string, name: string, url: string, is_active: bool}>}
     */
    public function index(DeliveryView $view, CourierLinks $links, string $id): JsonResponse
    {
        $sale = $this->sale($id);
        $orders = Order::query()->with(['items.options', 'landmark'])->where('sale_id', $sale->id)->whereNotNull('paid_at')->orderBy('created_at')->get();
        $waiting = DB::table('date_changes')->whereIn('order_id', $orders->modelKeys())->whereNull('answer')->pluck('order_id')->flip();
        $couriers = CourierLink::query()->where('sale_id', $sale->id)->whereNull('revoked_at')->orderBy('created_at')->get();

        return new JsonResponse([
            'orders' => $orders->map(fn (Order $order): array => [...$view->delivery($order), 'customer_name' => $order->customer_name, 'courier_link_id' => $order->courier_link_id, 'shop_amount' => $order->shop_amount, 'call_requested' => $order->call_requested_at !== null && $order->status->isRunning(), 'date_pending' => $waiting->has($order->id), 'code_blocked' => $order->status->isRunning() && $this->handover->isBlocked($order)])->all(),
            'couriers' => $couriers->map(static fn (CourierLink $link): array => ['id' => $link->id, 'name' => $link->courier_name, 'url' => $links->url($link), 'is_active' => $link->expires_at->isFuture()])->all(),
        ]);
    }

    /**
     * « Je commence à cuisiner » : les commandes d'un jour passent en préparation.
     *
     * @response array{count: int}
     */
    public function cook(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['slot_id' => 'required|uuid']);
        $orders = Order::query()->where('sale_id', $this->sale($id)->id)->where('slot_id', $data['slot_id'])->where('status', OrderStatus::Paid)
            // Le client n'a pas encore accepté la nouvelle date : rien à cuisiner pour lui
            ->whereNotIn('id', DB::table('date_changes')->select('order_id')->whereNull('answer'))->lockForUpdate()->get();
        foreach ($orders as $order) {
            $this->steps->move($order, OrderStatus::Preparing, 'shop', $this->mine->userId());
        }

        return new JsonResponse(['count' => $orders->count()]);
    }

    /**
     * Fait avancer une commande : prête, remise (avec ou sans code), client absent, client rappelé, code débloqué.
     *
     * @response array{status: 'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled'}
     */
    public function act(Request $request, string $id, string $action): JsonResponse
    {
        $data = $request->validate(['code' => 'nullable|digits:4']);
        $order = $this->steps->lock($id);
        if ($order->sale->shop_id !== $this->mine->get()->id) {
            throw new ApiException(ErrorCode::NotFound);
        }
        match ($action) {
            'ready' => $this->handover->ready($order, $this->mine->userId()),
            'handover' => $this->handover->finish($order, $data['code'] ?? null, 'shop', $this->mine->userId()),
            'absent' => $this->handover->absent($order, 'shop', $this->mine->userId()),
            'called' => $order->update(['call_requested_at' => null]),
            default => $this->handover->unblock($order),
        };

        return new JsonResponse(['status' => $order->status->value]);
    }

    /** Sa vente, et seulement la sienne. */
    private function sale(string $id): Sale
    {
        return Sale::query()->where('shop_id', $this->mine->get()->id)->findOrFail($id);
    }
}
