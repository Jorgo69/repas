<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ajouter un numéro Mobile Money pour recevoir ses gains.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Commands;

use App\Modules\Shops\Enums\Network;
use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;

final readonly class AddPayoutAccount implements Command
{
    public function __construct(public Shop $shop, public Network $network, public string $phone, public string $holderName) {}
}
