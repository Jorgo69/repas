<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Branche le module Messages.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Providers;

use App\Modules\Messages\Services\LocalSmsSender;
use App\Modules\Messages\Services\SmsSender;
use App\Shared\Modules\ModuleServiceProvider;

final class MessagesServiceProvider extends ModuleServiceProvider
{
    /** Le vrai fournisseur de SMS se branchera ici. */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, LocalSmsSender::class);
    }
}
