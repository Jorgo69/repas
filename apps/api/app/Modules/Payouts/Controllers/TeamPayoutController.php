<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: La finance : prend un retrait ou un remboursement, l'envoie hors de Wadu, puis écrit la preuve.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Controllers;

use App\Modules\Payouts\Models\Refund;
use App\Modules\Payouts\Models\Withdrawal;
use App\Modules\Payouts\Services\Refunds;
use App\Modules\Payouts\Services\Withdrawals;
use App\Shared\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class TeamPayoutController
{
    public function __construct(private readonly Withdrawals $withdrawals, private readonly Refunds $refunds, private readonly Audit $audit) {}

    /**
     * Retraits : à faire d'abord, puis les derniers terminés. Le numéro entier n'apparaît qu'à qui a pris la demande.
     *
     * @response array{data: list<array{id: string, reference: string, status: 'requested'|'taken'|'sent'|'cancelled'|'failed', name: string, amount: int, fee_amount: int, net_amount: int, network: 'mtn'|'moov'|'celtiis', last4: string, holder_name: string, phone: string|null, is_mine: bool, failure_reason: string|null, sent_reference: string|null, created_at: string}>}
     */
    public function withdrawals(): JsonResponse
    {
        $me = $this->me();
        $rows = Withdrawal::query()->with(['shop', 'payoutAccount'])->orderByRaw("status NOT IN ('requested', 'taken')")->orderByRaw("CASE WHEN status IN ('requested', 'taken') THEN extract(epoch FROM created_at) ELSE -extract(epoch FROM updated_at) END")->limit(100)->get();

        return new JsonResponse(['data' => $rows->map(static function (Withdrawal $one) use ($me): array {
            $isMine = $one->status->value === 'taken' && $one->taken_by_staff_id === $me;
            $account = $one->payoutAccount;

            return ['id' => $one->id, 'reference' => $one->reference, 'status' => $one->status->value, 'name' => $one->shop->name, 'amount' => $one->amount, 'fee_amount' => $one->fee_amount, 'net_amount' => $one->net_amount,
                'network' => $account->network->value, 'last4' => $account->phone_last4, 'holder_name' => $account->holder_name, 'phone' => $isMine ? $account->phone_encrypted : null, 'is_mine' => $isMine,
                'failure_reason' => $one->failure_reason, 'sent_reference' => $one->sent_reference, 'created_at' => $one->created_at->toIso8601ZuluString()];
        })->all()]);
    }

    /**
     * Remboursements : à faire d'abord. Le numéro proposé est celui de la commande.
     *
     * @response array{data: list<array{id: string, reference: string, status: 'to_do'|'taken'|'sent'|'to_retry', order_reference: string, cause: 'customer_cancel'|'shop_cancel'|'not_delivered'|'late_payment'|'double_payment'|'wrong_payment'|'claim', name: string, amount: int, last4: string, phone: string|null, is_mine: bool, failure_reason: string|null, sent_reference: string|null, created_at: string}>}
     */
    public function refunds(): JsonResponse
    {
        $me = $this->me();
        $rows = Refund::query()->with('order')->orderByRaw("status = 'sent'")->orderByRaw("CASE WHEN status <> 'sent' THEN extract(epoch FROM created_at) ELSE -extract(epoch FROM updated_at) END")->limit(100)->get();

        return new JsonResponse(['data' => $rows->map(static function (Refund $one) use ($me): array {
            $isMine = $one->status->value === 'taken' && $one->taken_by_staff_id === $me;
            $phone = $one->order->customer_phone;

            return ['id' => $one->id, 'reference' => $one->reference, 'status' => $one->status->value, 'order_reference' => $one->order->reference, 'cause' => $one->cause->value, 'name' => $one->order->customer_name, 'amount' => $one->amount,
                'last4' => substr($phone, -4), 'phone' => $isMine ? $phone : null, 'is_mine' => $isMine, 'failure_reason' => $one->failure_reason, 'sent_reference' => $one->sent_reference, 'created_at' => $one->created_at->toIso8601ZuluString()];
        })->all()]);
    }

    /**
     * Prend une demande. Le premier la bloque pour les autres.
     *
     * @response array{saved: true}
     */
    public function take(string $kind, string $id): JsonResponse
    {
        $kind === 'withdrawals' ? $this->withdrawals->take($this->withdrawal($id), $this->me()) : $this->refunds->take($this->refund($id), $this->me());
        // Le numéro entier devient visible : on garde qui l'a vu
        $this->audit->record('payout.taken', $kind, $id);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Argent envoyé : d'où, sa référence, son vrai coût et sa preuve.
     *
     * @response array{saved: true}
     */
    public function sent(Request $request, string $kind, string $id): JsonResponse
    {
        /** @var array{paid_from: string, sent_reference: string, proof_file_id: string, send_cost: int} $data */
        $data = $request->validate(['paid_from' => 'required|in:own_funds,aggregator', 'sent_reference' => 'required|string|min:3|max:80', 'proof_file_id' => 'required|uuid', 'send_cost' => 'required|integer|between:0,20000']);
        $data['send_cost'] = (int) $data['send_cost'];
        $kind === 'withdrawals' ? $this->withdrawals->sent($this->withdrawal($id), $data, $this->me()) : $this->refunds->sent($this->refund($id), $data, $this->me());
        $this->audit->record('payout.sent', $kind, $id, ['depuis' => $data['paid_from'], 'reference' => $data['sent_reference']]);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Envoi impossible, avec la raison.
     *
     * @response array{saved: true}
     */
    public function failed(Request $request, string $kind, string $id): JsonResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:3|max:200'])['reason'];
        $kind === 'withdrawals' ? $this->withdrawals->failed($this->withdrawal($id), $reason, $this->me()) : $this->refunds->failed($this->refund($id), $reason, $this->me());
        $this->audit->record('payout.failed', $kind, $id, ['raison' => $reason]);

        return new JsonResponse(['saved' => true]);
    }

    private function withdrawal(string $id): Withdrawal
    {
        return Withdrawal::query()->with(['shop.user', 'payoutAccount'])->lockForUpdate()->findOrFail($id);
    }

    private function refund(string $id): Refund
    {
        return Refund::query()->with('order')->lockForUpdate()->findOrFail($id);
    }

    private function me(): string
    {
        return (string) Auth::guard('staff')->id();
    }
}
