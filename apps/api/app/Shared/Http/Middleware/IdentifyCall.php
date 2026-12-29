<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Exige X-Device-Id et X-Request-Id sur chaque appel, et les fait suivre dans les journaux et les tâches de fond (décision 19).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:52
 */

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class IdentifyCall
{
    /** Adresses appelées sans nos en-têtes : services extérieurs, et balise image d'une page. */
    private const WITHOUT_HEADERS = ['v1/health', 'v1/webhooks/*', 'v1/private-files/*', 'v1/sales/*/image/*'];

    /**
     * Vérifie les identifiants avant tout traitement.
     *
     * @param  Closure(Request): Response  $next
     *
     * @throws ApiException 400 si un identifiant manque ou est mal formé
     */
    public function handle(Request $request, Closure $next): Response
    {
        $external = $request->is(...self::WITHOUT_HEADERS);
        $requestId = (string) $request->header('X-Request-Id');
        // Un service extérieur reçoit un numéro créé par nous, pour suivre quand même l'incident
        if ($external && ! Str::isUuid($requestId)) {
            $requestId = (string) Str::uuid7();
        }
        if (! Str::isUuid($requestId)) {
            throw new ApiException(ErrorCode::MissingRequestId);
        }
        Context::add('request_id', $requestId);

        $deviceId = (string) $request->header('X-Device-Id');
        if (! $external) {
            if (! Str::isUuid($deviceId)) {
                throw new ApiException(ErrorCode::MissingDeviceId);
            }
            $this->remember($deviceId, $request);
        }

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    /** Note le passage de l'appareil, au plus une écriture toutes les dix minutes. */
    private function remember(string $deviceId, Request $request): void
    {
        $now = now();
        $device = DB::table('devices')->where('id', $deviceId)->first(['last_seen_at', 'blocked_at']);
        // Un appareil coupé par l'équipe ne passe plus, sans dire pourquoi
        if ($device?->blocked_at !== null) {
            throw new ApiException(ErrorCode::SlowDown);
        }
        if ($device === null || $now->subMinutes(10)->greaterThan($device->last_seen_at)) {
            DB::table('devices')->upsert(
                ['id' => $deviceId, 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''), 'last_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['id'], ['user_agent', 'last_seen_at', 'updated_at'],
            );
        }
        Context::add('device_id', $deviceId);
    }
}
