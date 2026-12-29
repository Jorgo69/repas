<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Les cookies de session : un pour le site, un pour l'équipe. Illisibles par le JavaScript de la page.
 */

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

final class SessionCookie
{
    public const USER = 'session';

    public const STAFF = 'team_session';

    /** Crée le cookie d'une session. Une valeur vide l'efface. */
    public static function make(string $name, string $token, int $days): Cookie
    {
        return Cookie::create($name, $token, $token === '' ? 1 : now()->addDays($days)->getTimestamp(), '/', null, ! app()->isLocal() && ! app()->runningUnitTests(), true, false, Cookie::SAMESITE_LAX);
    }

    /** Lit le jeton d'un cookie, ou rien. */
    public static function read(Request $request, string $name): ?string
    {
        $token = $request->cookie($name);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /** Résume qui appelle, sans garder le jeton : « guest » pour un visiteur. */
    public static function fingerprint(Request $request): string
    {
        $token = self::read($request, $request->is('v1/team*') ? self::STAFF : self::USER);

        return $token === null ? 'guest' : hash('sha256', $token);
    }
}
