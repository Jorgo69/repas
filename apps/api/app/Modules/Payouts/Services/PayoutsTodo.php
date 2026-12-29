<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: « À faire » de la finance : remboursements, puis retraits, puis caisse du jour.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Services;

use App\Modules\Sales\Services\Calendar;
use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class PayoutsTodo implements TodoSource
{
    public function todo(): array
    {
        $refunds = DB::table('refunds')->where('status', '<>', 'sent')->selectRaw('count(*) as count, min(created_at) as oldest')->first();
        $withdrawals = DB::table('withdrawals')->whereIn('status', ['requested', 'taken'])->selectRaw('count(*) as count, min(created_at) as oldest')->first();
        // La caisse se contrôle une fois par jour, s'il y a déjà eu de l'argent
        $today = now(Calendar::ZONE)->startOfDay()->utc();
        $isDue = DB::table('money_moves')->where('created_at', '<', $today)->exists() && DB::table('cash_checks')->where('created_at', '>=', $today)->doesntExist();

        return [
            ['key' => 'refunds', 'label' => 'Remboursements à envoyer', 'path' => '/remboursements', 'priority' => 20, 'roles' => ['finance'], 'count' => (int) $refunds?->count, 'oldest' => $refunds?->oldest],
            ['key' => 'withdrawals', 'label' => 'Retraits à envoyer', 'path' => '/retraits', 'priority' => 40, 'roles' => ['finance'], 'count' => (int) $withdrawals?->count, 'oldest' => $withdrawals?->oldest],
            ['key' => 'cash', 'label' => 'Caisse à contrôler', 'path' => '/caisse', 'priority' => 90, 'roles' => ['finance'], 'count' => $isDue ? 1 : 0, 'oldest' => null],
        ];
    }
}
