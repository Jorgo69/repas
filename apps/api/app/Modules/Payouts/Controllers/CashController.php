<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Contrôle de caisse, récupération de nos fonds et corrections visibles.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Controllers;

use App\Modules\Payouts\Services\Cash;
use App\Shared\Audit\Audit;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CashController
{
    public function __construct(private readonly Cash $cash, private readonly Audit $audit) {}

    /**
     * Situation, derniers contrôles et derniers mouvements.
     *
     * @response array{now: array{aggregator: int, advanced: int, shops: int, refunds: int, ours_pending: int, ours: int}, checks: list<array{id: string, at: string, expected: int, real: int, staff: string, comment: string|null}>, moves: list<array{id: string, at: string, reason: 'payment'|'delivery'|'withdrawal_requested'|'withdrawal_sent'|'withdrawal_returned'|'refund_due'|'refund_sent'|'own_funds_recovered'|'correction', reference: string|null, aggregator: int, comment: string|null}>}
     */
    public function show(): JsonResponse
    {
        $at = static fn (string $date): string => CarbonImmutable::parse($date)->toIso8601ZuluString();
        $checks = DB::table('cash_checks')->join('staff_members', 'staff_members.id', '=', 'staff_id')->orderByDesc('cash_checks.created_at')->limit(30)->get(['cash_checks.*', 'staff_members.name']);
        // Seulement ce qui a bougé chez l'agrégateur : c'est là que l'on cherche un écart
        $moves = DB::table('money_moves')->join('money_lines', 'move_id', '=', 'money_moves.id')->join('money_accounts', 'money_accounts.id', '=', 'account_id')->where('type', 'aggregator')
            ->leftJoin('orders', 'orders.id', '=', 'order_id')->leftJoin('withdrawals', 'withdrawals.id', '=', 'withdrawal_id')->orderByDesc('money_moves.created_at')->limit(50)
            ->get(['money_moves.id', 'money_moves.created_at', 'money_moves.reason', 'money_moves.comment', 'money_lines.amount', DB::raw('coalesce(withdrawals.reference, orders.reference) as reference')]);

        return new JsonResponse([
            'now' => $this->cash->now(),
            'checks' => $checks->map(static fn ($one): array => ['id' => $one->id, 'at' => $at($one->created_at), 'expected' => (int) $one->expected_amount, 'real' => (int) $one->real_amount, 'staff' => $one->name, 'comment' => $one->comment])->all(),
            'moves' => $moves->map(static fn ($one): array => ['id' => $one->id, 'at' => $at($one->created_at), 'reason' => $one->reason, 'reference' => $one->reference, 'aggregator' => (int) $one->amount, 'comment' => $one->comment])->all(),
        ]);
    }

    /**
     * Compare avec le solde lu chez l'agrégateur. Un écart demande une explication.
     *
     * @status 201
     *
     * @response array{gap: int}
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate(['real_amount' => 'required|integer|between:0,100000000000', 'comment' => 'nullable|string|min:3|max:500']);
        $expected = $this->cash->now()['aggregator'];
        $gap = (int) $data['real_amount'] - $expected;
        if ($gap !== 0 && empty($data['comment'])) {
            throw ApiException::field('comment', "Il y a un écart de {$gap} F. Dites pourquoi, ou ce que vous allez vérifier.");
        }
        DB::table('cash_checks')->insert(['id' => (string) Str::uuid7(), 'expected_amount' => $expected, 'real_amount' => (int) $data['real_amount'], 'staff_id' => Auth::guard('staff')->id(), 'comment' => $data['comment'] ?? null, 'created_at' => now()]);

        return new JsonResponse(['gap' => $gap], 201);
    }

    /**
     * Nos fonds avancés sont revenus de chez l'agrégateur.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function recover(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => 'required|integer|min:1', 'cost' => 'required|integer|between:0,100000', 'reference' => 'required|string|min:3|max:80']);
        if ((int) $data['amount'] > $this->cash->now()['advanced']) {
            throw ApiException::field('amount', 'C’est plus que ce que nous avons avancé.');
        }
        if (DB::table('money_moves')->where('unique_key', 'recovered:'.mb_strtolower($data['reference']))->exists()) {
            throw new ApiException(ErrorCode::AlreadyExists, 'Cette référence est déjà enregistrée.');
        }
        $this->cash->recover((int) $data['amount'], (int) $data['cost'], $data['reference'], (string) Auth::guard('staff')->id());
        $this->audit->record('cash.recovered', 'cash', null, ['montant' => (int) $data['amount'], 'reference' => $data['reference']]);

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Corrige un écart, avec sa raison. Réservé à l'administrateur.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function correct(Request $request): JsonResponse
    {
        $data = $request->validate(['account' => 'required|in:aggregator,own_funds', 'amount' => 'required|integer|not_in:0|between:-10000000,10000000', 'comment' => 'required|string|min:10|max:500']);
        $this->cash->correct($data['account'], (int) $data['amount'], $data['comment'], (string) Auth::guard('staff')->id());
        $this->audit->record('cash.corrected', 'cash', null, ['compte' => $data['account'], 'montant' => (int) $data['amount'], 'raison' => $data['comment']]);

        return new JsonResponse(['saved' => true], 201);
    }
}
