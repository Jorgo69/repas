<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Étape d'une vente (parcours de la vendeuse).
 */

declare(strict_types=1);

namespace App\Modules\Sales\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Open = 'open';
    case Paused = 'paused';
    case Closed = 'closed';
    case Done = 'done';
    case Cancelled = 'cancelled';
}
