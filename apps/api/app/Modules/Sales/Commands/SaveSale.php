<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Créer une vente unique, ou changer une vente seulement cette semaine.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Commands;

use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;
use Carbon\CarbonImmutable;

final readonly class SaveSale implements Command
{
    /**
     * @param  array{opens_at: CarbonImmutable, closes_at: CarbonImmutable, allows_pickup: bool, allows_delivery: bool}|null  $values  null = plats seulement
     * @param  list<array{dish_id: string, price: int, max_quantity: int, max_per_customer?: int|null}>  $dishes
     * @param  list<array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}>  $slots
     */
    public function __construct(public Shop $shop, public ?string $saleId, public ?array $values, public array $dishes, public array $slots) {}
}
