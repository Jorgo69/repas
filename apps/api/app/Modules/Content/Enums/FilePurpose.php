<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: À quoi sert un fichier. Dit s'il deviendra public ou restera privé.
 */

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum FilePurpose: string
{
    case Dish = 'dish';
    case Shop = 'shop';
    case Identity = 'identity';
    case Claim = 'claim';
    case Proof = 'proof';

    /** Une pièce, une réclamation ou une preuve n'est jamais publique. */
    public function isPublic(): bool
    {
        return $this === self::Dish || $this === self::Shop;
    }
}
