<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Branche le module : adresses, vérification, liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Services\CategoryTodo;
use App\Modules\Catalog\Services\DishSubject;
use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    /** Annonce ses contenus et ses files. */
    public function register(): void
    {
        $this->app->tag(DishSubject::class, ModeratedSubject::TAG);
        $this->app->tag(CategoryTodo::class, TodoSource::TAG);
    }
}
