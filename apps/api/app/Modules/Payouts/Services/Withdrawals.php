<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Demandes de retrait : bloquer la somme, annuler, prendre, envoyer, rendre.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Services;

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Payouts\Enums\WithdrawalStatus;
use App\Modules\Payouts\Models\Withdrawal;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;

/** Rien ne part d'ici : l'équipe envoie l'argent, puis l'écrit. À appeler dans une transaction. */
final class Withdrawals
{
    private const PATH = '/ma-boutique/gains';

    public function __construct(private readonly Ledger $ledger, private readonly Settings $settings, private readonly Sending $sending, private readonly ShopAccess $shops) {}

    /**
     * Demande son argent. Les frais sont figés maintenant.
     *
     * @throws ApiException 422 montant ou numéro, 409 demande déjà ouverte
     */
    public function request(Shop $shop, int $amount): Withdrawal
    {
        // Deux demandes ensemble ne lisent pas le même solde
        $this->ledger->lockShop($shop->id);
        if (Withdrawal::query()->where('shop_id', $shop->id)->whereIn('status', [WithdrawalStatus::Requested, WithdrawalStatus::Taken])->exists()) {
            throw new ApiException(ErrorCode::AlreadyExists, 'Vous avez déjà une demande en cours.');
        }
        $fee = $this->settings->int('withdrawal_fee_amount');
        $min = max($this->settings->int('withdrawal_min_amount'), $fee + 1);
        if ($amount < $min) {
            throw ApiException::field('amount', "Minimum {$min} F.");
        }
        if ($amount > $this->ledger->shopBalances($shop->id)['available']) {
            throw ApiException::field('amount', 'Cette somme n’est pas encore disponible.');
        }
        $account = PayoutAccount::query()->where('shop_id', $shop->id)->where('is_default', true)->first() ?? throw ApiException::field('amount', 'Ajoutez d’abord votre numéro de retrait.');
        if ($account->usable_from->isFuture()) {
            throw ApiException::field('amount', 'Votre nouveau numéro n’est pas encore utilisable. C’est pour vous protéger.');
        }
        $withdrawal = Withdrawal::query()->create(['reference' => $this->sending->reference('RT'), 'shop_id' => $shop->id, 'payout_account_id' => $account->id, 'amount' => $amount, 'fee_amount' => $fee, 'net_amount' => $amount - $fee, 'status' => WithdrawalStatus::Requested]);
        $this->ledger->write(MoveReason::WithdrawalRequested, 'withdrawal:'.$withdrawal->id, [[AccountType::ShopAvailable, $amount, $shop->id], [AccountType::ShopRequested, -$amount, $shop->id]], ['withdrawal_id' => $withdrawal->id]);

        return $withdrawal;
    }

    /** Annule, tant que l'équipe ne l'a pas prise. */
    public function cancel(Withdrawal $withdrawal): void
    {
        if ($withdrawal->status !== WithdrawalStatus::Requested) {
            throw new ApiException(ErrorCode::WrongStep, 'L’équipe s’en occupe déjà.');
        }
        $this->giveBack($withdrawal, WithdrawalStatus::Cancelled);
    }

    /** Un membre s'en charge : les autres ne peuvent plus l'envoyer. */
    public function take(Withdrawal $withdrawal, string $staffId): void
    {
        if ($withdrawal->status !== WithdrawalStatus::Requested) {
            throw new ApiException($withdrawal->status === WithdrawalStatus::Taken ? ErrorCode::AlreadyTaken : ErrorCode::WrongStep);
        }
        $withdrawal->update(['status' => WithdrawalStatus::Taken, 'taken_by_staff_id' => $staffId]);
    }

    /** @param  array{paid_from: string, sent_reference: string, proof_file_id: string, send_cost: int}  $data */
    public function sent(Withdrawal $withdrawal, array $data, string $staffId): void
    {
        $withdrawal->update([...$this->sending->values($withdrawal, $data, $staffId), 'status' => WithdrawalStatus::Sent]);
        $this->sending->write(MoveReason::WithdrawalSent, 'withdrawal-sent:'.$withdrawal->id, [AccountType::ShopRequested, $withdrawal->shop_id], $withdrawal->amount, $withdrawal->net_amount, $data['paid_from'], $data['send_cost'], ['withdrawal_id' => $withdrawal->id], $staffId);
        $this->shops->tell($withdrawal->shop, 'withdrawal_sent', ['amount' => $withdrawal->net_amount, 'last4' => $withdrawal->payoutAccount->phone_last4], $withdrawal->id, self::PATH);
    }

    /** Envoi impossible : la somme redevient disponible, avec la raison. */
    public function failed(Withdrawal $withdrawal, string $reason, string $staffId): void
    {
        $this->sending->mustBeMine($withdrawal, $staffId);
        $this->giveBack($withdrawal, WithdrawalStatus::Failed, $reason, $staffId);
        $this->shops->tell($withdrawal->shop, 'withdrawal_failed', ['reason' => $reason], $withdrawal->id, self::PATH);
    }

    /** Rend la somme à la vendeuse. */
    private function giveBack(Withdrawal $withdrawal, WithdrawalStatus $status, ?string $reason = null, ?string $staffId = null): void
    {
        $withdrawal->update(['status' => $status, 'failure_reason' => $reason]);
        $this->ledger->write(MoveReason::WithdrawalReturned, 'withdrawal-returned:'.$withdrawal->id, [[AccountType::ShopRequested, $withdrawal->amount, $withdrawal->shop_id], [AccountType::ShopAvailable, -$withdrawal->amount, $withdrawal->shop_id]], ['withdrawal_id' => $withdrawal->id, 'staff_id' => $staffId]);
    }
}
