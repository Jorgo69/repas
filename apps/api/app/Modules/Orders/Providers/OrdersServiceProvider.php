<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Branche le module : adresses et horloge des réservations.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Providers;

use App\Modules\Orders\Services\OrderClock;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

final class OrdersServiceProvider extends ModuleServiceProvider
{
    /** Chaque minute, sans jamais se chevaucher. */
    public function boot(): void
    {
        parent::boot();
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => app(OrderClock::class)->tick())->name('commandes')->everyMinute()->withoutOverlapping(5);
        });
    }
}
