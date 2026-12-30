<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: État technique, pour l'administrateur et pour une surveillance extérieure.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Controllers;

use App\Modules\Watch\Services\SystemWatch;
use Illuminate\Http\JsonResponse;

final class SystemController
{
    /**
     * Chaque contrôle et son état.
     *
     * @response array{data: list<array{key: string, label: string, is_ok: bool, detail: string}>}
     */
    public function index(SystemWatch $watch): JsonResponse
    {
        return new JsonResponse(['data' => $watch->state()]);
    }

    /**
     * Pour un service de surveillance : 200 si tout va bien, 503 sinon. Le détail reste chez nous.
     *
     * @response array{status: 'ok'|'panne'}
     */
    public function health(SystemWatch $watch): JsonResponse
    {
        $isOk = $watch->problems() === [];

        return new JsonResponse(['status' => $isOk ? 'ok' : 'panne'], $isOk ? 200 : 503);
    }
}
