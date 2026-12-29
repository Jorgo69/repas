<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Les comptes entre lesquels l'argent bouge.
 */

declare(strict_types=1);

namespace App\Modules\Money\Enums;

enum AccountType: string
{
    case Aggregator = 'aggregator';
    case OwnFunds = 'own_funds';
    case ShopPending = 'shop_pending';
    case ShopAvailable = 'shop_available';
    case ShopRequested = 'shop_requested';
    case CustomerRefunds = 'customer_refunds';
    case CommissionPending = 'commission_pending';
    case Commission = 'commission';
}
