<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: « Prévenez-moi » sur un plat épuisé.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Controllers;

use App\Modules\Loyalty\Services\WaitingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WaitingListController
{
    /**
     * Attend qu'une portion se libère.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function store(Request $request, WaitingList $list, string $id): JsonResponse
    {
        $list->join($id, $request->validate(['email' => 'required|string|max:120'])['email']);

        return new JsonResponse(['saved' => true], 201);
    }
}
