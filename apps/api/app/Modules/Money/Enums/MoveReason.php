<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Pourquoi l'argent bouge.
 */

declare(strict_types=1);

namespace App\Modules\Money\Enums;

enum MoveReason: string
{
    case Payment = 'payment';
    case Delivery = 'delivery';
    case WithdrawalRequested = 'withdrawal_requested';
    case WithdrawalSent = 'withdrawal_sent';
    case WithdrawalReturned = 'withdrawal_returned';
    case RefundDue = 'refund_due';
    case RefundSent = 'refund_sent';
    case OwnFundsRecovered = 'own_funds_recovered';
    case Correction = 'correction';
}
