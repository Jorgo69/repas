<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Branche les retraits, les remboursements et la caisse.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Providers;

use App\Modules\Payouts\Services\PayoutsTodo;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;

final class PayoutsServiceProvider extends ModuleServiceProvider
{
    /** Ajoute ses lignes à « À faire ». */
    public function register(): void
    {
        parent::register();
        $this->app->tag(PayoutsTodo::class, TodoSource::TAG);
    }
}
