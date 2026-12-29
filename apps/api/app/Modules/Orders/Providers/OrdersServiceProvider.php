<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Branche le module : adresses et horloge des réservations.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Orders\Providers;

use App\Modules\Orders\Services\DateChanges;
use App\Modules\Orders\Services\HandoverClock;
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
            $schedule->call(static fn () => app(HandoverClock::class)->tick())->name('remises')->everyMinute()->withoutOverlapping(5);
            $schedule->call(static fn () => app(DateChanges::class)->tick())->name('nouvelles-dates')->everyMinute()->withoutOverlapping(5);
        });
    }
}
