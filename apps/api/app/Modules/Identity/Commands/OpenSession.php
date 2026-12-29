<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Demande : se connecter avec un code reçu. Crée le compte à la première fois.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Commands;

use App\Shared\Bus\Command;

final readonly class OpenSession implements Command
{
    public function __construct(public string $contact, public string $code, public string $deviceId) {}
}
