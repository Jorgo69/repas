<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Lieux vus par tout le monde : réglages publics, villes et repères.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

namespace App\Modules\Places\Controllers;

use App\Modules\Places\Models\City;
use App\Modules\Places\Services\LandmarkRequests;
use App\Modules\Places\Services\LandmarkSearch;
use App\Shared\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlaceController
{
    /**
     * Réglages publics.
     *
     * @response array{app_name: string, terms_version: string, payment_fee_rate_bp: int, commission_rate_bp: int, cities: list<array{id: string, name: string}>}
     */
    public function config(Settings $settings): JsonResponse
    {
        return new JsonResponse([
            'app_name' => $settings->string('app_name'), 'terms_version' => $settings->string('terms_version'),
            'payment_fee_rate_bp' => $settings->int('payment_fee_rate_bp'), 'commission_rate_bp' => $settings->int('commission_rate_bp'),
            'cities' => City::query()->where('is_open', true)->orderBy('name')->get(['id', 'name'])->toArray(),
        ]);
    }

    /**
     * Repères connus. Sans texte, les plus connus ; « is_close » : rien d'exact, voici ce qui ressemble.
     *
     * @response array{data: list<array{id: string, name: string, city: string}>, is_close: bool}
     */
    public function landmarks(Request $request, LandmarkSearch $search): JsonResponse
    {
        $data = $request->validate(['q' => 'nullable|string|min:2|max:60', 'city_id' => 'nullable|uuid']);
        $city = $data['city_id'] ?? null;
        if (! isset($data['q'])) {
            return new JsonResponse(['data' => $search->main($city)->toArray(), 'is_close' => false]);
        }
        $found = $search->exact($data['q'], $city);
        $isClose = $found->isEmpty();

        return new JsonResponse(['data' => ($isClose ? $search->close($data['q'], $city) : $found)->toArray(), 'is_close' => $isClose]);
    }

    /**
     * Note un lieu cherché sans résultat, pour que l'équipe l'ajoute.
     *
     * @response array{noted: bool}
     */
    public function miss(Request $request, LandmarkRequests $requests): JsonResponse
    {
        return new JsonResponse(['noted' => $requests->miss($request->validate(['q' => 'required|string|max:60'])['q'])]);
    }
}
