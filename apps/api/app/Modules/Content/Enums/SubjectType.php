<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Ce que l'équipe peut avoir à vérifier.
 */

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum SubjectType: string
{
    case Shop = 'shop';
    case Dish = 'dish';
    case File = 'file';
    case Rating = 'rating';
    /** Une personne qui essaie souvent de donner ses coordonnées */
    case Person = 'person';
}
