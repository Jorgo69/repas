<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Ce que fait un mot de la liste : refuser, faire vérifier, ou seulement noter.
 */

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum TermLevel: string
{
    case Refuse = 'refuse';
    case Hold = 'hold';
    case Note = 'note';
}
