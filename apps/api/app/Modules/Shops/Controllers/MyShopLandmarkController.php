<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Repères proposés par une vendeuse à l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Controllers;

use App\Modules\Places\Models\LandmarkRequest;
use App\Modules\Places\Services\LandmarkRequests;
use App\Modules\Shops\Services\MyShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MyShopLandmarkController
{
    public function __construct(private readonly MyShop $mine) {}

    /**
     * Mes repères proposés, le plus récent d'abord.
     *
     * @response array{data: list<array{id: string, name: string, status: 'open'|'added'|'refused'}>}
     */
    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => LandmarkRequest::query()->where('shop_id', $this->mine->get()->id)->latest()->limit(20)->get(['id', 'name', 'status'])->toArray()]);
    }

    /**
     * Propose un repère. Il ne sert qu'une fois validé par l'équipe.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function store(Request $request, LandmarkRequests $requests): JsonResponse
    {
        /** @var array{name: string, note: string, latitude?: float|null, longitude?: float|null} $data */
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100', 'note' => 'required|string|min:5|max:300',
            'latitude' => 'nullable|required_with:longitude|numeric|between:6,13', 'longitude' => 'nullable|required_with:latitude|numeric|between:0.5,4',
        ]);
        $shop = $this->mine->get();

        return new JsonResponse(['id' => $requests->propose($shop->id, $shop->city_id, $data)->id], 201);
    }
}
