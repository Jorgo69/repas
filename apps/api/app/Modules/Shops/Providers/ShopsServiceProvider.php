<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Branche le module : adresses, vérification, liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Shops\Providers;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Shops\Services\ShopSubject;
use App\Modules\Shops\Services\ShopTodo;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;

final class ShopsServiceProvider extends ModuleServiceProvider
{
    /** Annonce ses contenus et ses files. */
    public function register(): void
    {
        $this->app->tag(ShopSubject::class, ModeratedSubject::TAG);
        $this->app->tag(ShopTodo::class, TodoSource::TAG);
    }
}
