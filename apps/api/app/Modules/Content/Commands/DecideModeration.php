<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Décision de l'équipe sur un contenu : accepter ou retirer, avec la raison.
 */

declare(strict_types=1);

namespace App\Modules\Content\Commands;

use App\Shared\Bus\Command;

final readonly class DecideModeration implements Command
{
    public function __construct(public string $itemId, public bool $accept, public ?string $reason, public string $staffId) {}
}
