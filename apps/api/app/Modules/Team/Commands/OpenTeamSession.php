<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Demande : se connecter au back-office, en deux temps.
 */

declare(strict_types=1);

namespace App\Modules\Team\Commands;

use App\Shared\Bus\Command;

final readonly class OpenTeamSession implements Command
{
    public function __construct(public string $email, public string $password, public ?string $code) {}
}
