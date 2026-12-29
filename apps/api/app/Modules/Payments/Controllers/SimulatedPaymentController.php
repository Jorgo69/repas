<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Joue la réponse d'un client sur la fausse page de paiement. N'existe pas en vrai.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Modules\Payments\Services\SimulatedGateway;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SimulatedPaymentController
{
    /**
     * Réussit, refuse, ou se trompe de somme.
     *
     * @response array{return_url: string}
     */
    public function store(Request $request, SimulatedGateway $gateway, string $reference): JsonResponse
    {
        $result = $request->validate(['result' => 'required|in:approved,refused,wrong_amount'])['result'];

        return new JsonResponse(['return_url' => $gateway->answer($reference, $result) ?? throw new ApiException(ErrorCode::NotFound)]);
    }
}
