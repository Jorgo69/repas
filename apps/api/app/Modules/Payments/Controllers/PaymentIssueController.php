<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Paiements étranges : la finance les regarde et dit ce qu'il en est.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Modules\Payments\Models\Payment;
use App\Shared\Audit\Audit;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentIssueController
{
    /**
     * Paiements à regarder. Ceux qui sont dus au client ont déjà leur remboursement.
     *
     * @response array{data: list<array{id: string, reference: string, provider_reference: string|null, order_reference: string, issue: 'late'|'double'|'amount'|'fees', expected: int, debited: int, fee: int, at: string}>}
     */
    public function index(): JsonResponse
    {
        $rows = Payment::query()->with('order')->whereNotNull('issue')->whereNull('issue_resolved_at')->orderBy('confirmed_at')->limit(100)->get();

        return new JsonResponse(['data' => $rows->map(static fn (Payment $one): array => ['id' => $one->id, 'reference' => $one->merchant_reference, 'provider_reference' => $one->provider_reference, 'order_reference' => $one->order->reference, 'issue' => $one->issue?->value, 'expected' => $one->amount, 'debited' => (int) $one->debited_amount, 'fee' => (int) $one->provider_fee, 'at' => $one->confirmed_at?->toIso8601ZuluString()])->all()]);
    }

    /**
     * C'est vu, avec une explication.
     *
     * @response array{saved: true}
     */
    public function resolve(Request $request, Audit $audit, string $id): JsonResponse
    {
        $comment = $request->validate(['reason' => 'required|string|min:3|max:200'])['reason'];
        $done = Payment::query()->whereKey($id)->whereNotNull('issue')->whereNull('issue_resolved_at')->update(['issue_resolved_at' => now()]);
        if ($done === 0) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $audit->record('payment.issue_resolved', 'payment', $id, ['raison' => $comment]);

        return new JsonResponse(['saved' => true]);
    }
}
