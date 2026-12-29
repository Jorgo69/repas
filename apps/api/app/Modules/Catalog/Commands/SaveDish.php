<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Créer ou changer un plat.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Commands;

use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;

final readonly class SaveDish implements Command
{
    /**
     * @param  array<string, mixed>  $values  champs déjà validés
     * @param  list<array{id?: string|null, name: string, min_choices: int, max_choices: int, options: list<array{id?: string|null, name: string, extra_price: int}>}>|null  $groups  vide = aucun choix ; null = inchangé
     */
    public function __construct(public Shop $shop, public ?string $dishId, public array $values, public ?array $groups) {}
}
