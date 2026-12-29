<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Demande : recevoir un code de connexion.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Commands;

use App\Shared\Bus\Command;

final readonly class SendLoginCode implements Command
{
    public function __construct(public string $contact, public string $deviceId) {}
}
