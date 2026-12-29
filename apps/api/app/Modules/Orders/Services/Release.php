<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Rend l'argent d'une commande disponible pour la vendeuse, une seule fois.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/** Passe la part de la vendeuse et notre commission de « en attente » à « gagné ». */
final class Release
{
    public function __construct(private readonly Ledger $ledger) {}

    /** À appeler dans une transaction, commande verrouillée. */
    public function release(Order $order): void
    {
        // Un problème signalé retient l'argent jusqu'à la décision
        if ($order->released_at !== null || DB::table('claims')->where('order_id', $order->id)->whereIn('status', ['reported', 'to_decide'])->exists()) {
            return;
        }
        $order->update(['released_at' => now()]);
        // Notre part réelle : elle tient compte de ce que l'agrégateur a gardé en plus ou en moins
        $ours = $this->ledger->ofOrder(AccountType::CommissionPending, $order->id);
        $shop = $order->sale->shop_id;
        $this->ledger->write(MoveReason::Delivery, 'delivery:'.$order->id, [
            [AccountType::ShopPending, $order->shop_amount, $shop], [AccountType::ShopAvailable, -$order->shop_amount, $shop],
            [AccountType::CommissionPending, -$ours], [AccountType::Commission, $ours],
        ], ['order_id' => $order->id]);
    }
}
