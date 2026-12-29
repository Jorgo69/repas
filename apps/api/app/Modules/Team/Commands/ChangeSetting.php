<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Demande : donner une nouvelle valeur à un réglage.
 */

declare(strict_types=1);

namespace App\Modules\Team\Commands;

use App\Shared\Bus\Command;

final readonly class ChangeSetting implements Command
{
    public function __construct(public string $key, public int|string $value, public ?string $from, public string $reason, public string $staffId) {}
}
