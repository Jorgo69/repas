<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Branche le module Identité et reconnaît la personne d'une session, sur le site comme au back-office.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Providers;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\Sessions;
use App\Shared\Http\SessionCookie;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    /** Déclare la façon de lire la session d'une personne. */
    public function boot(): void
    {
        parent::boot();
        Auth::viaRequest('user-session', static function (Request $request): ?User {
            $id = app(Sessions::class)->owner('user', SessionCookie::read($request, SessionCookie::USER));

            return $id === null ? null : User::query()->where('status', 'active')->find($id);
        });
    }
}
