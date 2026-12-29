<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: « Recommander » : retrouve les mêmes plats, composés pareil, dans la vente ouverte de la boutique.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use App\Shared\Errors\ApiException;

final class Reorder
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Panier prêt, ou rien : pas de vente, ou plus aucun de ces plats.
     *
     * @return array{slug: string, items: list<array{sale_dish_id: string, quantity: int, option_ids: list<string>}>, is_partial: bool}|null
     */
    public function of(Order $order): ?array
    {
        $sale = Sale::query()->with(['shop', 'dishes'])->where('shop_id', $order->sale->shop_id)->where('status', SaleStatus::Open)->where('closes_at', '>', now())->orderBy('closes_at')->get()->first(static fn (Sale $sale): bool => $sale->takesOrders());
        if ($sale === null) {
            return null;
        }
        $dishIds = SaleDish::query()->findMany($order->items->pluck('sale_dish_id')->filter()->all())->pluck('dish_id', 'id');
        $items = array_values(array_filter($order->items->map(fn (OrderItem $item): ?array => $this->line($sale, $sale->dishes->firstWhere('dish_id', $dishIds->get($item->sale_dish_id)), $item))->all()));

        return $items === [] ? null : ['slug' => $sale->slug, 'items' => $items, 'is_partial' => count($items) < $order->items->count()];
    }

    /** @return array{sale_dish_id: string, quantity: int, option_ids: list<string>}|null une ligne encore possible aujourd'hui */
    private function line(Sale $sale, ?SaleDish $now, OrderItem $item): ?array
    {
        if ($now === null || $now->left() === 0) {
            return null;
        }
        $line = ['sale_dish_id' => $now->id, 'quantity' => min($item->quantity, $now->left(), $now->max_per_customer ?? 100), 'option_ids' => array_values($item->options->pluck('option_id')->filter()->map(strval(...))->all())];
        try {
            // Mêmes règles qu'une vraie commande : un choix retiré ou épuisé écarte la ligne
            $this->cart->read($sale, [$line]);
        } catch (ApiException) {
            return null;
        }

        return $line;
    }
}
