<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Étape du contrôle d'une photo.
 */

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum ReviewState: string
{
    /** L'analyse est en cours */
    case Checking = 'checking';
    case Published = 'published';
    /** L'équipe doit la voir */
    case Held = 'held';
    case Refused = 'refused';
}
