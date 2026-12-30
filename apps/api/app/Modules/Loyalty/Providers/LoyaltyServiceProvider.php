<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Branche la fidélité : une vente qui ouvre prévient les abonnés.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Providers;

use App\Modules\Loyalty\Jobs\TellFollowers;
use App\Modules\Loyalty\Services\WaitingList;
use App\Modules\Sales\Events\SaleOpened;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class LoyaltyServiceProvider extends ModuleServiceProvider
{
    /** Écoute les ouvertures ; chaque minute, regarde les portions libérées. */
    public function boot(): void
    {
        parent::boot();
        Event::listen(static fn (SaleOpened $event) => TellFollowers::dispatch($event->sale->id));
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => app(WaitingList::class)->tick())->name('liste-d-attente')->everyMinute()->withoutOverlapping(5);
        });
    }
}
