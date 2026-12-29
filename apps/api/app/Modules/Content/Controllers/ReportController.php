<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Signalement d'un contenu par n'importe qui.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Content\Controllers;

use App\Modules\Content\Commands\ReportContent;
use App\Modules\Content\Enums\SubjectType;
use App\Shared\Bus\CommandBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

final class ReportController
{
    /**
     * Signale un plat, une boutique ou un avis.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function store(Request $request, CommandBus $commands): JsonResponse
    {
        $data = $request->validate(['type' => 'required|in:shop,dish,rating', 'id' => 'required|uuid', 'reason' => 'required|in:contact,fake,offensive,other', 'comment' => 'nullable|string|max:300']);
        $userId = Auth::guard('user')->id();
        $deviceId = Context::get('device_id');
        $commands->dispatch(new ReportContent(SubjectType::from($data['type']), $data['id'], is_string($deviceId) ? $deviceId : '', $userId === null ? null : (string) $userId, $data['reason'], $data['comment'] ?? null));

        return new JsonResponse(['saved' => true], 201);
    }
}
