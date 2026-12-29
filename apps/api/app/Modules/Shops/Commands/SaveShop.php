<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ouvrir sa boutique ou changer sa fiche.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Commands;

use App\Shared\Bus\Command;

final readonly class SaveShop implements Command
{
    /** @param  array<string, mixed>  $values  champs déjà validés */
    public function __construct(public string $userId, public array $values, public bool $isNew) {}
}
