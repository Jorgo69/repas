<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Étapes d'un remboursement. Un envoi raté se reprend : la somme reste due.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Enums;

enum RefundStatus: string
{
    case ToDo = 'to_do';
    case Taken = 'taken';
    case Sent = 'sent';
    case ToRetry = 'to_retry';
}
