<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Décision de l'équipe sur un compte vendeur.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Commands;

use App\Shared\Bus\Command;

final readonly class DecideShopReview implements Command
{
    /** @param  'approved'|'to_fix'|'refused'  $result */
    public function __construct(public string $reviewId, public string $result, public ?string $reason, public string $staffId) {}
}
