<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Annule une commande et ouvre le remboursement dû. L'argent, lui, est rendu à la main.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Services\Refunds;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

/** À appeler dans une transaction. Décision 10 : le client à temps paie ses frais ; sinon la vendeuse les supporte. */
final class Cancellation
{
    public function __construct(
        private readonly OrderSteps $steps, private readonly Portions $portions, private readonly Ledger $ledger, private readonly Refunds $refunds,
        private readonly Messenger $messenger, private readonly TrackingLink $links, private readonly ShopAccess $shops,
    ) {}

    /**
     * Le client change d'avis, à temps.
     *
     * @throws ApiException 409 trop tard, avec la raison
     */
    public function byCustomer(Order $order): void
    {
        if (! $order->canBeCancelledByCustomer()) {
            throw new ApiException(ErrorCode::WrongStep, $order->status === OrderStatus::Paid ? 'Les commandes sont fermées : cette commande ne s’annule plus.' : 'La préparation a commencé : cette commande ne s’annule plus.');
        }
        $wasPaid = $order->paid_at !== null;
        $this->cancel($order, RefundCause::CustomerCancel, 'customer', $order->user_id, null);
        $shop = $order->sale->shop;
        if ($wasPaid) {
            $this->shops->tell($shop, 'order_dropped', ['name' => $order->customer_name, 'reference' => $order->reference, 'summary' => $order->summary()], $order->id, '/ma-boutique/ventes/'.$order->sale_id.'/commandes');
        }
    }

    /**
     * Annule une commande verrouillée. Une commande pas encore payée n'ouvre pas de remboursement.
     *
     * @param  'customer'|'shop'|'staff'|'system'  $actor
     *
     * @throws ApiException 409 déjà remise ou déjà annulée
     */
    public function cancel(Order $order, RefundCause $cause, string $actor, ?string $actorId, ?string $reason, ?string $claimId = null): void
    {
        $wasPaid = $order->status->isRunning();
        if (! $wasPaid && $order->status !== OrderStatus::ToPay) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $this->portions->release($order);
        $this->steps->move($order, OrderStatus::Cancelled, $actor, $actorId, $reason, ['reserved_until' => null]);
        if (! $wasPaid) {
            return;
        }
        $fee = $order->payment_fee_amount;
        [$due, $charged] = $cause === RefundCause::CustomerCancel ? [$order->total_amount - $fee, 0] : [$order->total_amount, $fee];
        $ours = $this->ledger->ofOrder(AccountType::CommissionPending, $order->id);
        $shop = $order->sale->shop_id;
        // Ce que l'agrégateur a gardé en plus ou en moins des frais prévus reste dans notre part
        $this->ledger->write(MoveReason::RefundDue, 'cancel:'.$order->id, [
            [AccountType::ShopPending, $order->shop_amount, $shop], [AccountType::CommissionPending, -$ours], [AccountType::ShopAvailable, $charged, $shop],
            [AccountType::CustomerRefunds, -$due], [AccountType::Commission, $due + $ours - $order->shop_amount - $charged],
        ], ['order_id' => $order->id, 'staff_id' => $actor === 'staff' ? $actorId : null]);
        $this->refunds->open($order, $cause, $due, ['payment_fee_kept' => $order->total_amount - $due, 'charged_to_shop' => $charged, 'claim_id' => $claimId, 'decided_by_staff_id' => $actor === 'staff' ? $actorId : null]);
        // Un problème encore ouvert est réglé par ce remboursement
        DB::table('claims')->where('order_id', $order->id)->whereIn('status', ['reported', 'to_decide'])->update(['status' => 'accepted', 'outcome' => 'refund', 'refund_amount' => $due, 'updated_at' => now()]);
        $this->messenger->reach($order->customer_email, $order->customer_phone, $reason === null ? 'order_cancelled' : 'order_cancelled_why', ['reference' => $order->reference, 'amount' => $due, 'reason' => (string) $reason, 'url' => $this->links->url($order)], $order->id);
    }

    /** Annule toutes les commandes d'une vente pas encore remises. */
    public function wholeSale(Sale $sale, string $reason, ?string $actorId, string $actor = 'shop'): void
    {
        foreach (Order::query()->where('sale_id', $sale->id)->whereIn('status', OrderStatus::notHanded())->orderBy('id')->pluck('id') as $id) {
            /** @var 'shop'|'staff' $actor */
            $this->cancel($this->steps->lock($id), RefundCause::ShopCancel, $actor, $actorId, $reason);
        }
    }

    /** Une boutique suspendue : ses ventes s'arrêtent, ses clients sont remboursés. */
    public function wholeShop(string $shopId, string $reason, string $staffId): void
    {
        $sales = Sale::query()->where('shop_id', $shopId)->where(static fn ($query) => $query->whereIn('status', [SaleStatus::Ready, SaleStatus::Open, SaleStatus::Paused, SaleStatus::Closed])->orWhereIn('id', Order::query()->select('sale_id')->whereIn('status', OrderStatus::notHanded())))->lockForUpdate()->get();
        foreach ($sales as $sale) {
            $this->wholeSale($sale, $reason, $staffId, 'staff');
            if ($sale->status !== SaleStatus::Done) {
                $sale->update(['status' => SaleStatus::Cancelled, 'cancel_reason' => $reason]);
            }
        }
    }

    /**
     * Ce qu'une suspension ou une annulation toucherait, avant de confirmer.
     *
     * @param  array{shop_id?: string, sale_id?: string}  $where
     * @return array{orders: int, amount: int, is_soon: bool} is_soon : une remise dans moins de 24 h
     */
    public function impact(array $where): array
    {
        $orders = Order::query()->with('slot')->whereNotNull('paid_at')->whereIn('status', OrderStatus::notHanded())
            ->when($where['sale_id'] ?? null, static fn ($query, $id) => $query->where('sale_id', $id))
            ->when($where['shop_id'] ?? null, static fn ($query, $id) => $query->whereHas('sale', static fn ($sale) => $sale->where('shop_id', $id)))->get();

        return ['orders' => $orders->count(), 'amount' => (int) $orders->sum('total_amount'), 'is_soon' => $orders->contains(static fn (Order $order): bool => $order->slot->starts_at->lessThan(now()->addDay()))];
    }
}
