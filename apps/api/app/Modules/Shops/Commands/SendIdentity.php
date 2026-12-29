<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Envoyer sa pièce et accepter les conditions.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Commands;

use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;

final readonly class SendIdentity implements Command
{
    public function __construct(public Shop $shop, public string $fileId, public string $fullName) {}
}
