<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Ce que le client voit de sa commande.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Shops\Services\ShopView;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class OrderView
{
    public function __construct(private readonly ShopView $shops, private readonly TrackingLink $links) {}

    /** @return array<string, mixed> page de suivi */
    public function tracking(Order $order): array
    {
        $order->loadMissing(['items.options', 'sale.shop.city', 'sale.shop.landmark', 'slot', 'landmark']);
        $shop = $order->sale->shop;
        // Payée : le code et, pour un retrait, l'adresse. Jamais avant, jamais après une annulation
        $open = $order->status->isRunning() || $order->status === OrderStatus::CustomerAbsent;

        return [
            'reference' => $order->reference, 'status' => $order->status->value, 'reserved_until' => $order->status === OrderStatus::ToPay ? $order->reserved_until?->toIso8601ZuluString() : null,
            'sale_slug' => $order->sale->slug, 'closes_at' => $order->sale->closes_at->toIso8601ZuluString(), 'shop' => ['name' => $shop->name, 'slug' => $shop->slug, 'city' => $shop->city->name, 'photo' => $this->shops->photo($shop)],
            'mode' => $order->mode, 'slot' => ['id' => $order->slot_id, 'starts_at' => $order->slot->starts_at->toIso8601ZuluString(), 'ends_at' => $order->slot->ends_at->toIso8601ZuluString()],
            'items' => $this->items($order), 'amounts' => $this->amounts($order),
            'handover_code' => $open ? $order->handover_code_encrypted : null,
            'pickup_place' => $open && $order->mode === 'pickup' ? ['description' => $shop->place_description, 'landmark' => $shop->landmark?->name, 'latitude' => $shop->latitude, 'longitude' => $shop->longitude] : null,
            'place' => $order->mode === 'delivery' ? ['description' => (string) $order->place_description, 'landmark' => $order->landmark?->name, 'has_position' => $order->latitude !== null] : null,
            'receiver_name' => $order->receiver_name, 'customer_name' => $order->customer_name, 'payment_issue' => $this->issue($order), 'refunds' => $this->refunds($order), 'call_requested' => $order->call_requested_at !== null,
            'steps' => DB::table('order_events')->where('order_id', $order->id)->whereRaw('from_status IS DISTINCT FROM to_status')->orderBy('created_at')->get(['to_status', 'created_at'])->map(static fn ($event): array => ['status' => (string) $event->to_status, 'at' => CarbonImmutable::parse($event->created_at)->toIso8601ZuluString()])->all(),
        ];
    }

    /** @return array{reference: string, token: string, status: string, shop_name: string, summary: string, total: int, slot_starts_at: string} ligne de « Mes commandes » */
    public function line(Order $order): array
    {
        return ['reference' => $order->reference, 'token' => $this->links->token($order->id), 'status' => $order->status->value, 'shop_name' => $order->sale->shop->name, 'summary' => $order->summary(), 'total' => $order->total_amount, 'slot_starts_at' => $order->slot->starts_at->toIso8601ZuluString()];
    }

    /** @return array{dishes: int, delivery: int, payment_fee: int, total: int} */
    public function amounts(Order $order): array
    {
        return ['dishes' => $order->dishes_amount, 'delivery' => $order->delivery_amount, 'payment_fee' => $order->payment_fee_amount, 'total' => $order->total_amount];
    }

    /** @return list<array{name: string, quantity: int, unit_price: int, options: list<string>}> */
    public function items(Order $order): array
    {
        return array_values($order->items->map(static fn (OrderItem $item): array => ['name' => $item->dish_name, 'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'options' => array_values($item->options->pluck('option_name')->all())])->all());
    }

    /** @return list<array{amount: int, is_sent: bool}> argent que nous lui rendons */
    private function refunds(Order $order): array
    {
        return array_values(DB::table('refunds')->where('order_id', $order->id)->orderBy('created_at')->get(['amount', 'status'])->map(static fn ($refund): array => ['amount' => (int) $refund->amount, 'is_sent' => $refund->status === 'sent'])->all());
    }

    /** Un paiement arrivé trop tard ou en double : l'équipe le rend. */
    private function issue(Order $order): ?string
    {
        $issue = DB::table('payments')->where('order_id', $order->id)->whereIn('issue', ['late', 'double', 'amount'])->orderByDesc('confirmed_at')->value('issue');

        return $issue === null ? null : (string) $issue;
    }
}
