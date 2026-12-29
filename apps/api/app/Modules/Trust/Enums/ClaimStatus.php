<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Étapes d'une réclamation.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Enums;

enum ClaimStatus: string
{
    case Reported = 'reported';
    case ToDecide = 'to_decide';
    case Accepted = 'accepted';
    case Refused = 'refused';

    /** L'argent de la commande attend encore. */
    public function isOpen(): bool
    {
        return $this === self::Reported || $this === self::ToDecide;
    }
}
