<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Branche le module Équipe, ses rôles et la lecture de sa session.
 */

declare(strict_types=1);

namespace App\Modules\Team\Providers;

use App\Modules\Identity\Services\Sessions;
use App\Modules\Team\Console\CreateAdmin;
use App\Modules\Team\Middleware\RequireRole;
use App\Modules\Team\Models\StaffMember;
use App\Shared\Http\SessionCookie;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;

final class TeamServiceProvider extends ModuleServiceProvider
{
    /** Déclare le rôle, la session de l'équipe et la commande du premier administrateur. */
    public function boot(): void
    {
        parent::boot();
        $this->app->make(Router::class)->aliasMiddleware('role', RequireRole::class);
        $this->commands([CreateAdmin::class]);
        Auth::viaRequest('staff-session', static function (Request $request): ?StaffMember {
            $id = app(Sessions::class)->owner('staff', SessionCookie::read($request, SessionCookie::STAFF));

            return $id === null ? null : StaffMember::query()->where('status', 'active')->find($id);
        });
    }
}
