<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:07
 *
 * @ Description: Rend les deux bus uniques dans l'application.
 */

declare(strict_types=1);

namespace App\Shared\Bus;

use Illuminate\Support\ServiceProvider;

final class BusServiceProvider extends ServiceProvider
{
    /** Une seule instance de chaque bus, sinon les associations se perdent. */
    public function register(): void
    {
        $this->app->singleton(CommandBus::class);
        $this->app->singleton(QueryBus::class);
    }
}
