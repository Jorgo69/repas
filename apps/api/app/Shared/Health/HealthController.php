<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Dit si l'API et ce dont elle dépend répondent. Lu par Docker et par la surveillance.
 */

declare(strict_types=1);

namespace App\Shared\Health;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Contrôle de santé public. Ne donne que « ok » ou « panne », jamais le détail d'une erreur.
 * Dépendances : PostgreSQL et Redis.
 */
final class HealthController
{
    /**
     * Interroge chaque service.
     *
     * @return JsonResponse 200 si tout répond, 503 dès qu'un service manque
     */
    public function __invoke(): JsonResponse
    {
        $services = [
            'database' => $this->answers(static fn () => DB::select('select 1')),
            'redis' => $this->answers(static fn () => Redis::connection()->command('ping')),
        ];

        // Une seule panne suffit : le serveur ne doit plus recevoir de visiteurs
        $healthy = ! in_array('panne', $services, true);

        return new JsonResponse(['status' => $healthy ? 'ok' : 'panne', 'services' => $services], $healthy ? 200 : 503);
    }

    /**
     * Essaie un appel et traduit le résultat.
     *
     * @param  Closure(): mixed  $call
     * @return string « ok » ou « panne »
     */
    private function answers(Closure $call): string
    {
        try {
            $call();

            return 'ok';
        } catch (Throwable $error) {
            // Le détail reste dans nos journaux : cette adresse est ouverte à tous
            report($error);

            return 'panne';
        }
    }
}
