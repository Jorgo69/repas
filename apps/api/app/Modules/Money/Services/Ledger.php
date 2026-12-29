<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Écrit les mouvements d'argent et calcule les soldes. Aucun solde n'est jamais modifié à la main.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Money\Services;

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Livre de comptes. Positif : ce que nous avons. Négatif : ce que nous devons ou gagnons.
 * La somme d'un mouvement vaut toujours 0 ; la base le vérifie aussi.
 */
final class Ledger
{
    /**
     * Écrit un mouvement, une seule fois par clé.
     *
     * @param  list<array{0: AccountType, 1: int, 2?: string|null}>  $lines  compte, montant, boutique
     * @param  array{order_id?: string, withdrawal_id?: string, refund_id?: string, staff_id?: string|null, comment?: string}  $links
     * @return bool faux si ce fait était déjà écrit
     *
     * @throws InvalidArgumentException si la somme n'est pas 0
     */
    public function write(MoveReason $reason, string $uniqueKey, array $lines, array $links = []): bool
    {
        $lines = array_values(array_filter($lines, static fn (array $line): bool => $line[1] !== 0));
        if (array_sum(array_column($lines, 1)) !== 0 || $lines === []) {
            throw new InvalidArgumentException("Mouvement déséquilibré : {$uniqueKey}");
        }

        return DB::transaction(function () use ($reason, $uniqueKey, $lines, $links): bool {
            $moveId = (string) Str::uuid7();
            $written = DB::table('money_moves')->insertOrIgnore([...$links,
                'id' => $moveId, 'reason' => $reason->value, 'unique_key' => $uniqueKey,
                'request_id' => Context::get('request_id') ?? (string) Str::uuid7(), 'created_at' => now(),
            ]);
            // Le même fait annoncé deux fois ne compte qu'une fois
            if ($written === 0) {
                return false;
            }
            DB::table('money_lines')->insert(array_map(fn (array $line): array => [
                'id' => (string) Str::uuid7(), 'move_id' => $moveId, 'account_id' => $this->account($line[0], $line[2] ?? null), 'amount' => $line[1],
            ], $lines));

            return true;
        });
    }

    /** Somme écrite sur un compte pour une commande. */
    public function ofOrder(AccountType $type, string $orderId): int
    {
        return (int) DB::table('money_lines')->join('money_moves', 'money_moves.id', '=', 'move_id')->join('money_accounts', 'money_accounts.id', '=', 'account_id')
            ->where('order_id', $orderId)->where('type', $type->value)->sum('amount');
    }

    /** Solde d'un compte, dans le sens des écritures. */
    public function balance(AccountType $type, ?string $shopId = null): int
    {
        return (int) DB::table('money_lines')->join('money_accounts', 'money_accounts.id', '=', 'account_id')
            ->where('type', $type->value)->where('shop_id', $shopId)->sum('amount');
    }

    /**
     * Gains d'une boutique, en montants positifs : ce que nous lui devons.
     *
     * @return array{pending: int, available: int, requested: int}
     */
    public function shopBalances(string $shopId): array
    {
        $sums = DB::table('money_lines')->join('money_accounts', 'money_accounts.id', '=', 'account_id')
            ->where('shop_id', $shopId)->groupBy('type')->selectRaw('type, sum(amount) as total')->pluck('total', 'type');

        return [
            'pending' => -(int) ($sums[AccountType::ShopPending->value] ?? 0),
            'available' => -(int) ($sums[AccountType::ShopAvailable->value] ?? 0),
            'requested' => -(int) ($sums[AccountType::ShopRequested->value] ?? 0),
        ];
    }

    /** Bloque les gains d'une boutique jusqu'à la fin de la transaction : deux retraits ne lisent pas le même solde. */
    public function lockShop(string $shopId): void
    {
        DB::select('select pg_advisory_xact_lock(hashtextextended(?, 1))', [$shopId]);
    }

    /** Trouve le compte, ou le crée à sa première utilisation. */
    private function account(AccountType $type, ?string $shopId): string
    {
        $where = ['type' => $type->value, 'shop_id' => $shopId];
        DB::table('money_accounts')->insertOrIgnore([...$where, 'id' => (string) Str::uuid7(), 'created_at' => now(), 'updated_at' => now()]);

        return (string) DB::table('money_accounts')->where($where)->value('id');
    }
}
