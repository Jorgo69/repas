<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Étapes d'un retrait.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Taken = 'taken';
    case Sent = 'sent';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
