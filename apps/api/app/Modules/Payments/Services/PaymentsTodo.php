<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: « À faire » : paiements à regarder.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class PaymentsTodo implements TodoSource
{
    public function todo(): array
    {
        $row = DB::table('payments')->whereNotNull('issue')->whereNull('issue_resolved_at')->selectRaw('count(*) as count, min(confirmed_at) as oldest')->first();

        return [['key' => 'payment_issues', 'label' => 'Paiements à regarder', 'path' => '/paiements', 'priority' => 35, 'roles' => ['finance'], 'count' => (int) $row?->count, 'oldest' => $row?->oldest]];
    }
}
