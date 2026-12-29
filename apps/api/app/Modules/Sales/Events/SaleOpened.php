<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Une vente vient de s'ouvrir au public.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Events;

use App\Modules\Sales\Models\Sale;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class SaleOpened implements ShouldDispatchAfterCommit
{
    public function __construct(public Sale $sale) {}
}
