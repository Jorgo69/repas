<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 10:07
 *
 * @ Description: Vitrine de l'accueil : ce qu'on peut commander en ce moment, dans une ville ou partout.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Shared\Bus\Query;

final readonly class ShowcaseOf implements Query
{
    public function __construct(public ?string $cityId) {}
}
