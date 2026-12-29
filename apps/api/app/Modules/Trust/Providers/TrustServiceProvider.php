<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Branche les réclamations, l'aide et les avis.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Providers;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Team\Contracts\TodoSource;
use App\Modules\Trust\Services\Claims;
use App\Modules\Trust\Services\RatingSubject;
use App\Modules\Trust\Services\TrustTodo;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

final class TrustServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        $this->app->tag(TrustTodo::class, TodoSource::TAG);
        $this->app->tag(RatingSubject::class, ModeratedSubject::TAG);
    }

    /** Chaque minute : une réclamation sans réponse passe à l'équipe. */
    public function boot(): void
    {
        parent::boot();
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => app(Claims::class)->tick())->name('reclamations')->everyMinute()->withoutOverlapping(5);
        });
    }
}
