<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Branche le module.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

namespace App\Modules\Places\Providers;

use App\Modules\Places\Services\PlaceTodo;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;

final class PlacesServiceProvider extends ModuleServiceProvider
{
    /** Annonce les repères proposés à la liste « À faire ». */
    public function register(): void
    {
        $this->app->tag(PlaceTodo::class, TodoSource::TAG);
    }
}
