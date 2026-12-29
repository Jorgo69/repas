<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Remboursements dus aux clients : ouvrir, prendre, envoyer, reprendre.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Enums\RefundStatus;
use App\Modules\Payouts\Models\Refund;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;

/** L'équipe envoie l'argent elle-même, puis l'écrit ici. À appeler dans une transaction. */
final class Refunds
{
    public function __construct(private readonly Sending $sending, private readonly Messenger $messenger, private readonly TrackingLink $links) {}

    /**
     * Ouvre un remboursement. La dette doit déjà être écrite dans le livre de comptes.
     *
     * @param  int  $due  somme due au client, avant nos éventuels frais d'envoi
     * @param  array<string, mixed>  $values  payment_id, claim_id, payment_fee_kept, charged_to_shop, decided_by_staff_id
     */
    public function open(Order $order, RefundCause $cause, int $due, array $values = []): Refund
    {
        // Les frais d'envoi annoncés à la commande ; jamais plus que la somme due
        $fee = min((int) ($order->rules['refund_send_fee_amount'] ?? 0), $due - 1);

        return Refund::query()->create([...$values, 'reference' => $this->sending->reference('RB'), 'order_id' => $order->id, 'cause' => $cause, 'send_fee_amount' => $fee, 'amount' => $due - $fee, 'status' => RefundStatus::ToDo]);
    }

    /** Un membre s'en charge. */
    public function take(Refund $refund, string $staffId): void
    {
        if (! in_array($refund->status, [RefundStatus::ToDo, RefundStatus::ToRetry], true)) {
            throw new ApiException($refund->status === RefundStatus::Taken ? ErrorCode::AlreadyTaken : ErrorCode::WrongStep);
        }
        $refund->update(['status' => RefundStatus::Taken, 'taken_by_staff_id' => $staffId]);
    }

    /** @param  array{paid_from: string, sent_reference: string, proof_file_id: string, send_cost: int}  $data */
    public function sent(Refund $refund, array $data, string $staffId): void
    {
        $refund->update([...$this->sending->values($refund, $data, $staffId), 'status' => RefundStatus::Sent]);
        $this->sending->write(MoveReason::RefundSent, 'refund-sent:'.$refund->id, [AccountType::CustomerRefunds, null], $refund->amount + $refund->send_fee_amount, $refund->amount, $data['paid_from'], $data['send_cost'], ['refund_id' => $refund->id, 'order_id' => $refund->order_id], $staffId);
        $order = $refund->order;
        $this->messenger->reach($order->customer_email, $order->customer_phone, 'refund_sent', ['amount' => $refund->amount, 'reference' => $order->reference, 'url' => $this->links->url($order)], $refund->id);
    }

    /** Envoi impossible : la somme reste due, une autre personne peut reprendre. */
    public function failed(Refund $refund, string $reason, string $staffId): void
    {
        $this->sending->mustBeMine($refund, $staffId);
        $refund->update(['status' => RefundStatus::ToRetry, 'failure_reason' => $reason, 'taken_by_staff_id' => null]);
    }
}
