<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Créer ou changer une semaine type.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Commands;

use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;

final readonly class SavePlan implements Command
{
    /**
     * @param  array{name: string, opens_day: int, opens_time: string, closes_day: int, closes_time: string, allows_pickup: bool, allows_delivery: bool}  $values
     * @param  list<array{dish_id: string, price: int, max_quantity: int, max_per_customer?: int|null}>  $dishes
     * @param  list<array{days_after_closing: int, starts_time: string, ends_time: string}>  $slots
     */
    public function __construct(public Shop $shop, public ?string $planId, public array $values, public array $dishes, public array $slots) {}
}
