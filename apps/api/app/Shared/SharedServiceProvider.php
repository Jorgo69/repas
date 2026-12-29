<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Branche ce qui sert à tous les modules : réglages, tables communes et limites d'appels.
 */

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Http\Limits;
use App\Shared\Settings\Settings;
use Illuminate\Support\ServiceProvider;

final class SharedServiceProvider extends ServiceProvider
{
    /** Une instance des réglages par appel, relue à l'appel suivant. */
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    /** Tables communes et limites. */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Limits::register();
    }
}
