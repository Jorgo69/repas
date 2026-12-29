<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Pourquoi un client est remboursé.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Enums;

enum RefundCause: string
{
    case CustomerCancel = 'customer_cancel';
    case ShopCancel = 'shop_cancel';
    case NotDelivered = 'not_delivered';
    case LatePayment = 'late_payment';
    case DoublePayment = 'double_payment';
    case WrongPayment = 'wrong_payment';
    case Claim = 'claim';
}
