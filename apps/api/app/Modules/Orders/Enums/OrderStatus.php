<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Étapes d'une commande.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Enums;

enum OrderStatus: string
{
    case ToPay = 'to_pay';
    case Expired = 'expired';
    case Paid = 'paid';
    case Preparing = 'preparing';
    case OnTheWay = 'on_the_way';
    case ReadyForPickup = 'ready_for_pickup';
    case Delivered = 'delivered';
    case CustomerAbsent = 'customer_absent';
    case Cancelled = 'cancelled';

    /** L'argent est là et le plat reste dû. */
    public function isRunning(): bool
    {
        return in_array($this, [self::Paid, self::Preparing, self::OnTheWay, self::ReadyForPickup], true);
    }

    /** @return list<self> étapes qui occupent une portion */
    public static function holding(): array
    {
        return [self::ToPay, self::Paid, self::Preparing, self::OnTheWay, self::ReadyForPickup, self::Delivered, self::CustomerAbsent];
    }
}
