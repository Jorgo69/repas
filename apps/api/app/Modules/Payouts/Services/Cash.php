<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Caisse : ce que Wadu calcule, comparé à ce que dit l'agrégateur.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Services;

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Un écart se voit et s'explique : rien n'est corrigé en silence. */
final class Cash
{
    public function __construct(private readonly Ledger $ledger) {}

    /**
     * Situation du moment. L'argent chez l'agrégateur vaut toujours : dû aux vendeuses + à rembourser + notre part + nos fonds avancés.
     *
     * @return array{aggregator: int, advanced: int, shops: int, refunds: int, ours_pending: int, ours: int}
     */
    public function now(): array
    {
        $sums = DB::table('money_lines')->join('money_accounts', 'money_accounts.id', '=', 'account_id')->groupBy('type')->selectRaw('type, sum(amount) as total')->pluck('total', 'type');
        $of = static fn (AccountType $type): int => (int) ($sums[$type->value] ?? 0);

        return [
            'aggregator' => $of(AccountType::Aggregator), 'advanced' => -$of(AccountType::OwnFunds),
            'shops' => -$of(AccountType::ShopPending) - $of(AccountType::ShopAvailable) - $of(AccountType::ShopRequested), 'refunds' => -$of(AccountType::CustomerRefunds),
            'ours_pending' => -$of(AccountType::CommissionPending), 'ours' => -$of(AccountType::Commission),
        ];
    }

    /** Nos fonds avancés reviennent de chez l'agrégateur, qui peut garder des frais. */
    public function recover(int $amount, int $cost, string $reference, string $staffId): void
    {
        $this->ledger->write(MoveReason::OwnFundsRecovered, 'recovered:'.mb_strtolower($reference), [[AccountType::OwnFunds, $amount], [AccountType::Aggregator, -$amount - $cost], [AccountType::Commission, $cost]], ['staff_id' => $staffId, 'comment' => $reference]);
    }

    /** Correction visible, avec sa raison : l'écart passe dans notre part, jamais dans celle d'une vendeuse. */
    public function correct(string $account, int $amount, string $comment, string $staffId): void
    {
        $this->ledger->write(MoveReason::Correction, 'correction:'.Str::uuid7(), [[AccountType::from($account), $amount], [AccountType::Commission, -$amount]], ['staff_id' => $staffId, 'comment' => $comment]);
    }
}
