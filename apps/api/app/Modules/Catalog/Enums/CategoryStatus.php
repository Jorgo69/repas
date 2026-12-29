<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Étape d'une catégorie.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

enum CategoryStatus: string
{
    case Proposed = 'proposed';
    case Active = 'active';
    case Refused = 'refused';
    case Hidden = 'hidden';
}
