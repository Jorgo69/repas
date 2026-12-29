<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Branche le module : analyse d'images, contrôle des textes, contenus vérifiables.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Content\Providers;

use App\Modules\Content\Contracts\ImageAnalysis;
use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Services\ContentTodo;
use App\Modules\Content\Services\FileSubject;
use App\Modules\Content\Services\HttpImageAnalysis;
use App\Modules\Content\Services\PersonSubject;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;

final class ContentServiceProvider extends ModuleServiceProvider
{
    /** Associe chaque contrat à sa vraie version. */
    public function register(): void
    {
        $this->app->bind(ImageAnalysis::class, HttpImageAnalysis::class);
        // Les mots de la liste sont relus à chaque appel, une seule fois
        $this->app->scoped(TextGuard::class);
        $this->app->tag([FileSubject::class, PersonSubject::class], ModeratedSubject::TAG);
        $this->app->tag(ContentTodo::class, TodoSource::TAG);
    }
}
