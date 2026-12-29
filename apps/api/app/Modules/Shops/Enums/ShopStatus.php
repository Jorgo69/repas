<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Étape d'un compte vendeur (parcours de la vendeuse).
 */

declare(strict_types=1);

namespace App\Modules\Shops\Enums;

enum ShopStatus: string
{
    case Incomplete = 'incomplete';
    case ToReview = 'to_review';
    case ToFix = 'to_fix';
    case Approved = 'approved';
    case Refused = 'refused';
    case Suspended = 'suspended';
}
