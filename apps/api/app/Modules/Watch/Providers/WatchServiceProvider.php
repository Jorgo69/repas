<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Branche la veille : battements, alertes, ménage et sauvegardes.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Providers;

use App\Modules\Team\Contracts\TodoSource;
use App\Modules\Watch\Console\BackupCommand;
use App\Modules\Watch\Console\RestoreCommand;
use App\Modules\Watch\Jobs\Heartbeat;
use App\Modules\Watch\Services\Backups;
use App\Modules\Watch\Services\Checks;
use App\Modules\Watch\Services\Cleaner;
use App\Modules\Watch\Services\SystemTodo;
use App\Modules\Watch\Services\SystemWatch;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

final class WatchServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        $this->app->tag(SystemTodo::class, TodoSource::TAG);
    }

    /** Heures creuses pour le ménage et l'essai de restauration. */
    public function boot(): void
    {
        parent::boot();
        $this->commands([BackupCommand::class, RestoreCommand::class]);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static function (): void {
                app(Checks::class)->record('scheduler', true);
                Heartbeat::dispatch();
            })->name('battement')->everyMinute();
            $schedule->call(static fn () => app(SystemWatch::class)->tell())->name('alertes')->everyFifteenMinutes();
            $schedule->call(static fn () => app(Cleaner::class)->clean())->name('menage')->dailyAt('02:30');
            if (config('watch.backups')) {
                $schedule->call(static fn () => app(Backups::class)->run())->name('sauvegarde')->everyFifteenMinutes()->withoutOverlapping(30);
                $schedule->call(static fn () => app(Backups::class)->try())->name('essai-de-restauration')->monthlyOn(1, '03:00');
            }
        });
    }
}
