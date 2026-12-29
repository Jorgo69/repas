<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Branche le module : adresses et horloge des ventes.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Providers;

use App\Modules\Sales\Services\SaleClock;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

final class SalesServiceProvider extends ModuleServiceProvider
{
    /** Chaque minute, sans jamais se chevaucher. */
    public function boot(): void
    {
        parent::boot();
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => app(SaleClock::class)->tick())->name('ventes')->everyMinute()->withoutOverlapping(5);
        });
    }
}
