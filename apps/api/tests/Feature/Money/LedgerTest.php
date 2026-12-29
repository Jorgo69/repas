<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:21
 *
 * @ Description: Le livre de comptes : toujours équilibré, jamais deux fois le même fait, jamais modifié. Exemple de 5 600 F du schéma.
 */

declare(strict_types=1);

use App\Modules\Money\Enums\AccountType as A;
use App\Modules\Money\Enums\MoveReason as R;
use App\Modules\Money\Services\Ledger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('tombe juste sur l’exemple de 5 600 F', function (): void {
    $ledger = app(Ledger::class);
    $shop = (string) Str::uuid7();
    $ledger->write(R::Payment, 'p1', [[A::Aggregator, 5500], [A::ShopPending, -5000, $shop], [A::CommissionPending, -500]]);
    $ledger->write(R::Delivery, 'd1', [[A::ShopPending, 5000, $shop], [A::ShopAvailable, -5000, $shop], [A::CommissionPending, 500], [A::Commission, -500]]);
    expect($ledger->shopBalances($shop))->toBe(['pending' => 0, 'available' => 5000, 'requested' => 0]);
    $ledger->write(R::WithdrawalRequested, 'w1', [[A::ShopAvailable, 5000, $shop], [A::ShopRequested, -5000, $shop]]);
    $ledger->write(R::WithdrawalSent, 'w2', [[A::ShopRequested, 5000, $shop], [A::OwnFunds, -5000]]);
    $ledger->write(R::OwnFundsRecovered, 'o1', [[A::OwnFunds, 5000], [A::Aggregator, -5000]]);

    expect($ledger->balance(A::Aggregator))->toBe(500)->and($ledger->balance(A::Commission))->toBe(-500)->and($ledger->balance(A::OwnFunds))->toBe(0)
        ->and((int) DB::table('money_lines')->sum('amount'))->toBe(0);
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
});

it('n’écrit jamais deux fois le même fait', function (): void {
    $ledger = app(Ledger::class);
    $lines = [[A::Aggregator, 100], [A::Commission, -100]];
    expect($ledger->write(R::Payment, 'p1', $lines))->toBeTrue()->and($ledger->write(R::Payment, 'p1', $lines))->toBeFalse()->and($ledger->balance(A::Aggregator))->toBe(100);
});

it('refuse un mouvement déséquilibré dans le code', function (): void {
    app(Ledger::class)->write(R::Payment, 'p1', [[A::Aggregator, 100], [A::Commission, -90]]);
})->throws(InvalidArgumentException::class);

it('refuse un mouvement déséquilibré dans la base', function (): void {
    app(Ledger::class)->write(R::Payment, 'p1', [[A::Aggregator, 100], [A::Commission, -100]]);
    DB::table('money_lines')->insert(['id' => (string) Str::uuid7(), 'move_id' => DB::table('money_moves')->value('id'), 'account_id' => DB::table('money_accounts')->value('id'), 'amount' => 7]);
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
})->throws(QueryException::class, 'déséquilibré');

it('interdit de modifier une ligne', function (): void {
    app(Ledger::class)->write(R::Payment, 'p1', [[A::Aggregator, 100], [A::Commission, -100]]);
    DB::table('money_lines')->update(['amount' => 1]);
})->throws(QueryException::class, 'ajout seul');
