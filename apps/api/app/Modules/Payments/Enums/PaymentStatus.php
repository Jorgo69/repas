<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Où en est un paiement. Un refus de l'agrégateur n'est jamais une fin : le client peut réussir ensuite.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Enums;

enum PaymentStatus: string
{
    case Started = 'started';
    case Confirmed = 'confirmed';
    case Expired = 'expired';
    case AmountMismatch = 'amount_mismatch';
}
