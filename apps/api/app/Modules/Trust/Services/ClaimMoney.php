<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Rembourse un client après une réclamation, sur les gains de la vendeuse.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Services\Cancellation;
use App\Modules\Orders\Services\Release;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Services\Refunds;
use App\Modules\Trust\Models\Claim;
use App\Shared\Errors\ApiException;
use Illuminate\Support\Facades\DB;

/** À appeler dans une transaction, commande verrouillée, réclamation déjà fermée. */
final class ClaimMoney
{
    public function __construct(private readonly Ledger $ledger, private readonly Refunds $refunds, private readonly Release $release, private readonly Cancellation $cancellation) {}

    /** Ce qui peut encore être rendu sur cette commande. */
    public function max(string $orderId, int $total): int
    {
        // Un paiement en double ou en retard se rend à part : il ne compte pas ici
        return $total - (int) DB::table('refunds')->where('order_id', $orderId)->whereNull('payment_id')->sum(DB::raw('amount + send_fee_amount'));
    }

    /**
     * Rend une somme. Plat jamais remis : la commande entière est annulée.
     *
     * @throws ApiException 422 somme impossible
     */
    public function refund(Claim $claim, int $amount, ?string $staffId): void
    {
        $order = $claim->order;
        $max = $this->max($order->id, $order->total_amount);
        if ($amount < 1 || $amount > $max) {
            throw ApiException::field('amount', "Entre 1 F et {$max} F.");
        }
        if ($order->status->isRunning()) {
            if ($amount !== $order->total_amount) {
                throw ApiException::field('amount', "Le plat n’est pas remis : rendez tout, {$order->total_amount} F.");
            }
            $this->cancellation->cancel($order, RefundCause::NotDelivered, $staffId === null ? 'shop' : 'staff', $staffId, null, $claim->id);

            return;
        }
        // L'argent se libère d'abord, puis la somme rendue est retenue : si elle a déjà tout retiré, ses prochains gains la couvrent
        $this->release->release($order);
        $base = $order->dishes_amount + $order->delivery_amount;
        // Pas de commission sur ce qui est rendu
        $given = intdiv($order->commission_amount * min($amount, $base), $base);
        $this->ledger->write(MoveReason::RefundDue, 'claim:'.$claim->id, [
            [AccountType::ShopAvailable, $amount - $given, $order->sale->shop_id], [AccountType::Commission, $given], [AccountType::CustomerRefunds, -$amount],
        ], ['order_id' => $order->id, 'staff_id' => $staffId]);
        $this->refunds->open($order, RefundCause::Claim, $amount, ['claim_id' => $claim->id, 'charged_to_shop' => $amount - $given, 'decided_by_staff_id' => $staffId]);
    }
}
