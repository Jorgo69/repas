<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: « Mes gains » : ce qui est à elle, et ses demandes de retrait.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Controllers;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Modules\Money\Services\Ledger;
use App\Modules\Payouts\Models\Withdrawal;
use App\Modules\Payouts\Services\Withdrawals;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EarningsController
{
    public function __construct(private readonly MyShop $mine, private readonly Withdrawals $withdrawals) {}

    /**
     * Mes gains.
     *
     * @response array{pending: int, available: int, requested: int, min_amount: int, fee_amount: int, hours: int, account: array{network: 'mtn'|'moov'|'celtiis', last4: string, holder_name: string, usable_from: string, is_usable: bool}|null, withdrawals: list<array{id: string, reference: string, amount: int, fee_amount: int, net_amount: int, status: 'requested'|'taken'|'sent'|'cancelled'|'failed', failure_reason: string|null, sent_reference: string|null, proof_url: string|null, requested_at: string, sent_at: string|null}>}
     */
    public function show(Ledger $ledger, Settings $settings, Photos $photos): JsonResponse
    {
        $shop = $this->mine->get();
        $account = PayoutAccount::query()->where('shop_id', $shop->id)->where('is_default', true)->first();
        $list = Withdrawal::query()->where('shop_id', $shop->id)->orderByDesc('created_at')->limit(30)->get();
        $proofs = StoredFile::query()->findMany($list->pluck('proof_file_id')->filter()->all())->keyBy('id');

        return new JsonResponse([
            ...$ledger->shopBalances($shop->id), 'min_amount' => $settings->int('withdrawal_min_amount'), 'fee_amount' => $settings->int('withdrawal_fee_amount'), 'hours' => $settings->int('withdrawal_hours'),
            'account' => $account === null ? null : ['network' => $account->network->value, 'last4' => $account->phone_last4, 'holder_name' => $account->holder_name, 'usable_from' => $account->usable_from->toIso8601ZuluString(), 'is_usable' => $account->usable_from->isPast()],
            'withdrawals' => $list->map(static fn (Withdrawal $one): array => [
                'id' => $one->id, 'reference' => $one->reference, 'amount' => $one->amount, 'fee_amount' => $one->fee_amount, 'net_amount' => $one->net_amount, 'status' => $one->status->value, 'failure_reason' => $one->failure_reason, 'sent_reference' => $one->sent_reference,
                'proof_url' => $one->proof_file_id !== null && $proofs->has($one->proof_file_id) ? $photos->privateUrl($proofs[$one->proof_file_id]) : null, 'requested_at' => $one->created_at->toIso8601ZuluString(), 'sent_at' => $one->sent_at?->toIso8601ZuluString(),
            ])->all(),
        ]);
    }

    /**
     * Demande son argent.
     *
     * @status 201
     *
     * @response array{id: string, reference: string}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => 'required|integer|min:1']);
        $made = $this->withdrawals->request($this->mine->get(), (int) $data['amount']);

        return new JsonResponse(['id' => $made->id, 'reference' => $made->reference], 201);
    }

    /**
     * Annule sa demande, tant que l'équipe ne l'a pas prise.
     *
     * @response array{saved: true}
     */
    public function cancel(string $id): JsonResponse
    {
        $this->withdrawals->cancel(Withdrawal::query()->where('shop_id', $this->mine->get()->id)->lockForUpdate()->findOrFail($id));

        return new JsonResponse(['saved' => true]);
    }
}
