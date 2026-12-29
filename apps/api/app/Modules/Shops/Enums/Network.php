<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Réseaux Mobile Money du Bénin.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Enums;

enum Network: string
{
    case Mtn = 'mtn';
    case Moov = 'moov';
    case Celtiis = 'celtiis';
}
