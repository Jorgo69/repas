<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Prend et rend des portions. La base tranche : jamais plus que le maximum, même à la même seconde.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Sales\Models\SaleDish;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class Portions
{
    /**
     * Prend tout, ou rien : à appeler dans une transaction, annulée si l'erreur monte.
     *
     * @param  list<array{sale_dish_id: string, quantity: int}>  $lines
     *
     * @throws ApiException 409 avec ce qui manque
     */
    public function take(array $lines): void
    {
        $missing = [];
        foreach ($this->byDish($lines) as $id => $quantity) {
            // Une seule opération : « prends si pris + demandé ≤ maximum »
            $taken = DB::update('UPDATE sale_dishes SET taken_quantity = taken_quantity + ?, updated_at = now() WHERE id = ? AND taken_quantity + ? <= max_quantity', [$quantity, $id, $quantity]);
            if ($taken === 0) {
                $missing[$id] = SaleDish::query()->with('dish')->findOrFail($id);
            }
        }
        if ($missing === []) {
            return;
        }
        $fields = [];
        foreach ($lines as $i => $line) {
            if (isset($missing[$line['sale_dish_id']])) {
                $fields["items.{$i}.quantity"] = $missing[$line['sale_dish_id']]->left() === 0 ? 'Épuisé' : 'Maximum '.$missing[$line['sale_dish_id']]->left();
            }
        }
        $first = reset($missing);
        throw new ApiException(ErrorCode::SoldOut, $first->left() === 0 ? "« {$first->dish->name} » vient d’être épuisé." : "Il ne reste que {$first->left()} « {$first->dish->name} ».", $fields);
    }

    /** Rend les portions d'une commande. */
    public function release(Order $order): void
    {
        foreach ($this->byDish($this->of($order)) as $id => $quantity) {
            DB::update('UPDATE sale_dishes SET taken_quantity = greatest(0, taken_quantity - ?), updated_at = now() WHERE id = ?', [$quantity, $id]);
        }
    }

    /**
     * Refuse ce qui dépasse le maximum par personne, compté par numéro.
     *
     * @param  list<array{sale_dish_id: string, quantity: int}>  $lines
     *
     * @throws ApiException 422
     */
    public function checkLimit(array $lines, string $phone, ?string $exceptOrderId = null): void
    {
        $wanted = $this->byDish($lines);
        $dishes = SaleDish::query()->with('dish')->whereNotNull('max_per_customer')->findMany(array_keys($wanted));
        foreach ($dishes as $dish) {
            $already = (int) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_id')->where('sale_dish_id', $dish->id)->where('customer_phone', $phone)
                ->whereIn('status', array_column(OrderStatus::holding(), 'value'))->when($exceptOrderId, static fn ($query, $id) => $query->where('orders.id', '<>', $id))->sum('quantity');
            if ($already + $wanted[$dish->id] > $dish->max_per_customer) {
                $text = "« {$dish->dish->name} » : {$dish->max_per_customer} au plus par personne.".($already > 0 ? " Vous en avez déjà {$already}." : '');
                throw new ApiException(ErrorCode::LimitPerCustomer, $text, ['items' => $text]);
            }
        }
    }

    /** @return list<array{sale_dish_id: string, quantity: int}> */
    public function of(Order $order): array
    {
        return array_values($order->items->map(static fn ($item): array => ['sale_dish_id' => $item->sale_dish_id, 'quantity' => $item->quantity])->all());
    }

    /**
     * Regroupe par plat, toujours dans le même ordre : deux commandes ne se bloquent pas l'une l'autre.
     *
     * @param  list<array{sale_dish_id: string, quantity: int}>  $lines
     * @return array<string, int>
     */
    private function byDish(array $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $totals[$line['sale_dish_id']] = ($totals[$line['sale_dish_id']] ?? 0) + $line['quantity'];
        }
        ksort($totals);

        return $totals;
    }
}
