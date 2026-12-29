<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Enregistre un paiement confirmé : la commande et l'argent s'écrivent ensemble, ou pas du tout.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\Portions;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Payments\Contracts\PaymentState;
use App\Modules\Payments\Enums\PaymentIssue;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Services\Refunds;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Errors\ApiException;
use Illuminate\Support\Facades\DB;

final class PaymentRecorder
{
    /** Essais rapprochés, un par minute, avant de passer à un toutes les dix minutes. */
    private const CLOSE_CHECKS = 15;

    /** L'agrégateur éteint un paiement en attente après 24 h. */
    private const GIVE_UP_HOURS = 25;

    public function __construct(
        private readonly Ledger $ledger, private readonly OrderSteps $steps, private readonly Portions $portions,
        private readonly Messenger $messenger, private readonly ShopAccess $shops, private readonly TrackingLink $links, private readonly Refunds $refunds,
    ) {}

    /** À appeler dans une transaction. Rejouée, elle ne fait rien de plus. */
    public function record(Payment $payment, PaymentState $state): Payment
    {
        // Toujours la commande d'abord, puis le paiement : deux confirmations ensemble attendent leur tour
        $order = $this->steps->lock($payment->order_id);
        $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
        if ($payment->confirmed_at !== null) {
            return $payment;
        }
        if ($state->status !== 'approved') {
            $over = $state->status === 'expired' || $payment->created_at->addHours(self::GIVE_UP_HOURS)->isPast();
            $payment->update(['checks' => $payment->checks + 1, 'status' => $over ? PaymentStatus::Expired : PaymentStatus::Started, 'next_check_at' => $over ? null : now()->addMinutes($payment->checks < self::CLOSE_CHECKS ? 1 : 10)]);

            return $payment;
        }
        $issue = match (true) {
            $state->amount !== $payment->asked_amount => PaymentIssue::Amount,
            $order->paid_at !== null => PaymentIssue::Double,
            ! $this->canStillServe($order) => PaymentIssue::Late,
            // Il sera servi, mais la somme débitée n'est pas celle qu'on lui a montrée
            $state->debited !== $payment->amount => PaymentIssue::Fees,
            default => null,
        };
        $payment->update([
            'status' => $issue === PaymentIssue::Amount ? PaymentStatus::AmountMismatch : PaymentStatus::Confirmed, 'issue' => $issue, 'confirmed_at' => now(), 'next_check_at' => null,
            'debited_amount' => $state->debited, 'provider_fee' => $state->fee,
            // En retard ou en double : le remboursement ouvert juste après suffit, il n'y a rien d'autre à regarder
            'issue_resolved_at' => in_array($issue, [PaymentIssue::Late, PaymentIssue::Double], true) ? now() : null,
        ]);
        $issue === null || $issue === PaymentIssue::Fees ? $this->pay($order, $payment, $state) : $this->owe($order, $payment, $state);

        return $payment;
    }

    /** La portion est toujours réservée, ou il en reste une et la vente est ouverte. */
    private function canStillServe(Order $order): bool
    {
        if ($order->status === OrderStatus::ToPay) {
            return true;
        }
        if ($order->status !== OrderStatus::Expired || ! $order->sale->takesOrders()) {
            return false;
        }
        try {
            // Point de retour : si un plat manque, rien n'est pris
            DB::transaction(fn () => $this->portions->take($this->portions->of($order)));

            return true;
        } catch (ApiException) {
            return false;
        }
    }

    /** Commande payée. */
    private function pay(Order $order, Payment $payment, PaymentState $state): void
    {
        $this->steps->move($order, OrderStatus::Paid, 'system', null, null, ['paid_at' => now(), 'reserved_until' => null]);
        $received = $state->debited - $state->fee;
        // Ce que l'agrégateur garde en plus ou en moins des frais prévus se retrouve dans notre part
        $this->ledger->write(MoveReason::Payment, 'payment:'.$payment->id, [
            [AccountType::Aggregator, $received], [AccountType::ShopPending, -$order->shop_amount, $order->sale->shop_id], [AccountType::CommissionPending, $order->shop_amount - $received],
        ], ['order_id' => $order->id]);

        $shop = $order->sale->shop;
        $this->messenger->reach($order->customer_email, $order->customer_phone, 'order_paid', ['shop' => $shop->name, 'reference' => $order->reference, 'url' => $this->links->url($order)], $order->id);
        // Email pour chaque commande ; un SMS coûte, donc un seul par vente
        $this->shops->tell($shop, 'order_new', ['summary' => $order->summary()], $shop->user->email ? $order->id : $order->sale_id, '/ma-boutique/ventes/'.$order->sale_id);
    }

    /** Argent reçu mais pas de plat à donner : nous le devons au client. L'équipe le rend à la main. */
    private function owe(Order $order, Payment $payment, PaymentState $state): void
    {
        $this->ledger->write(MoveReason::Payment, 'payment:'.$payment->id, [
            [AccountType::Aggregator, $state->debited - $state->fee], [AccountType::CustomerRefunds, -$state->debited], [AccountType::CommissionPending, $state->fee],
        ], ['order_id' => $order->id]);
        $this->refunds->open($order, match ($payment->issue) {
            PaymentIssue::Late => RefundCause::LatePayment, PaymentIssue::Double => RefundCause::DoublePayment, default => RefundCause::WrongPayment,
        }, $state->debited, ['payment_id' => $payment->id]);
        $this->messenger->reach($order->customer_email, $order->customer_phone, 'payment_to_return', ['reference' => $order->reference, 'amount' => $state->debited, 'url' => $this->links->url($order)], $payment->id);
    }
}
