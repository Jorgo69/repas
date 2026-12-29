<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Étape d'un plat.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

enum DishStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
    case HiddenByTeam = 'hidden_by_team';
}
