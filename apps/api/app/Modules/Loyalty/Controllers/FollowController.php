<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Suivre une vendeuse sans compte, et arrêter en un clic.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Controllers;

use App\Modules\Loyalty\Services\Follows;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FollowController
{
    public function __construct(private readonly Follows $follows) {}

    /**
     * Demande à suivre. Un email part pour confirmer.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate(['email' => 'required|string|max:120']);
        $shop = Shop::query()->where('slug', $slug)->first();
        if ($shop === null || ! $shop->isPublic()) {
            throw new ApiException(ErrorCode::NotFound);
        }
        $this->follows->ask($shop, $data['email']);

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Confirme, depuis l'email.
     *
     * @response array{name: string, slug: string}
     */
    public function confirm(Request $request): JsonResponse
    {
        return new JsonResponse($this->follows->confirm($request->validate(['token' => 'required|string|max:120'])['token']));
    }

    /**
     * N'écrit plus à cette personne pour cette boutique.
     *
     * @response array{name: string, slug: string}
     */
    public function stop(Request $request): JsonResponse
    {
        return new JsonResponse($this->follows->stop($request->validate(['token' => 'required|string|max:120'])['token']));
    }

    /**
     * Combien de personnes suivent ma boutique. Jamais leurs adresses.
     *
     * @response array{count: int}
     */
    public function count(MyShop $mine): JsonResponse
    {
        return new JsonResponse(['count' => $this->follows->active($mine->get()->id)->count()]);
    }
}
