<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Rôles de l'équipe. L'administrateur a tous les droits.
 */

declare(strict_types=1);

namespace App\Modules\Team\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Verification = 'verification';
    case Finance = 'finance';
    case Support = 'support';
    case Catalog = 'catalog';
}
