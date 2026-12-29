<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Chercher un plat commandable : mot, jour, ville, catégorie, près d'un point.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Shared\Bus\Query;

final readonly class SearchDishes implements Query
{
    /** @param  array{float, float}|null  $near */
    public function __construct(public string $text, public ?string $day, public ?string $cityId, public ?string $categoryId, public ?array $near) {}
}
