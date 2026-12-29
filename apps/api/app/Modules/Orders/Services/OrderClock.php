<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Rend les portions des commandes restées sans paiement.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

final class OrderClock
{
    public function __construct(private readonly OrderSteps $steps, private readonly Portions $portions) {}

    /** Passe chaque minute. */
    public function tick(): void
    {
        $late = Order::query()->where('status', OrderStatus::ToPay)->where('reserved_until', '<=', now())->orderBy('reserved_until')->limit(500)->pluck('id');
        foreach ($late as $id) {
            DB::transaction(function () use ($id): void {
                $order = $this->steps->lock($id);
                // Payée ou relancée juste avant : on n'y touche plus
                if ($order->status === OrderStatus::ToPay && $order->reserved_until?->isFuture() !== true) {
                    $this->portions->release($order);
                    $this->steps->move($order, OrderStatus::Expired, 'system');
                }
            });
        }
    }
}
