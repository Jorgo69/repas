<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: L'équipe retrouve une commande par sa référence, un nom ou un numéro.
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
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\Cancellation;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\OrderView;
use App\Modules\Payouts\Enums\RefundCause;
use App\Shared\Audit\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class TeamOrderController
{
    /**
     * Cherche des commandes, les plus récentes d'abord.
     *
     * @response array{data: list<array{id: string, reference: string, status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', created_at: string, shop_name: string, customer_name: string, customer_phone: string, mode: 'pickup'|'delivery', slot_starts_at: string, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, amounts: array{dishes: int, delivery: int, payment_fee: int, total: int}, payments: list<array{reference: string, status: 'started'|'confirmed'|'expired'|'amount_mismatch', issue: string|null, amount: int, at: string}>, steps: list<array{status: 'to_pay'|'expired'|'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', actor: string, reason: string|null, at: string}>}>}
     */
    public function index(Request $request, OrderView $view): JsonResponse
    {
        $q = trim($request->validate(['q' => 'nullable|string|max:60', 'left' => 'nullable|integer|in:1'])['q'] ?? '');
        $like = '%'.addcslashes($q, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $q) ?? '';
        $orders = Order::query()->with(['items.options', 'slot', 'sale.shop'])
            // Payées, et un jour après le créneau personne n'a rien dit
            ->when($request->boolean('left'), static fn ($query) => $query->whereIn('status', OrderStatus::notHanded())->whereNotNull('paid_at')->whereHas('slot', static fn ($slot) => $slot->where('ends_at', '<', now()->subDay())))->when($q !== '', static fn ($query) => $query->where(static fn ($query) => $query->whereRaw('reference ILIKE ?', [$like])->orWhereRaw('customer_name ILIKE ?', [$like])
            ->when(strlen($digits) >= 6, static fn ($query) => $query->orWhereRaw('customer_phone LIKE ?', ['%'.$digits.'%']))))->orderByDesc('created_at')->limit(30)->get();
        $payments = DB::table('payments')->whereIn('order_id', $orders->modelKeys())->orderBy('created_at')->get()->groupBy('order_id');
        $events = DB::table('order_events')->whereIn('order_id', $orders->modelKeys())->orderBy('created_at')->get()->groupBy('order_id');
        $at = static fn (string $time): string => CarbonImmutable::parse($time)->toIso8601ZuluString();

        return new JsonResponse(['data' => $orders->map(static fn (Order $order): array => [
            'id' => $order->id, 'reference' => $order->reference, 'status' => $order->status->value, 'created_at' => $order->created_at->toIso8601ZuluString(), 'shop_name' => $order->sale->shop->name, 'customer_name' => $order->customer_name, 'customer_phone' => $order->customer_phone,
            'mode' => $order->mode, 'slot_starts_at' => $order->slot->starts_at->toIso8601ZuluString(), 'items' => $view->items($order), 'amounts' => $view->amounts($order),
            'payments' => $payments->get($order->id, collect())->map(static fn ($payment): array => ['reference' => $payment->merchant_reference, 'status' => $payment->status, 'issue' => $payment->issue, 'amount' => (int) $payment->amount, 'at' => $at($payment->created_at)])->values()->all(),
            'steps' => $events->get($order->id, collect())->map(static fn ($event): array => ['status' => $event->to_status, 'actor' => $event->actor_type, 'reason' => $event->reason, 'at' => $at($event->created_at)])->values()->all(),
        ])->all()]);
    }

    /**
     * Annule une commande jamais remise : le client est remboursé en entier, les frais sont pour la vendeuse.
     *
     * @response array{saved: true}
     */
    public function cancel(Request $request, OrderSteps $steps, Cancellation $cancellation, Audit $audit, string $id): JsonResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:3|max:200'])['reason'];
        $cancellation->cancel($steps->lock($id), RefundCause::NotDelivered, 'staff', (string) Auth::guard('staff')->id(), $reason);
        $audit->record('order.cancelled', 'order', $id, ['raison' => $reason]);

        return new JsonResponse(['saved' => true]);
    }
}
