<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Lieux vus par tout le monde : réglages publics, villes et repères.
 */

declare(strict_types=1);

namespace App\Modules\Places\Controllers;

use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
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
     * Repères connus, en tapant quelques lettres.
     *
     * @response array{data: list<array{id: string, name: string, city: string}>}
     */
    public function landmarks(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => 'required|string|min:2|max:60', 'city_id' => 'nullable|uuid']);
        $words = array_filter(explode(' ', Landmark::searchable($data['q'])));
        $found = Landmark::query()->join('cities', 'cities.id', '=', 'city_id')->where('is_active', true)->where('is_open', true)
            ->when($data['city_id'] ?? null, static fn ($q, $city) => $q->where('city_id', $city))
            // Chaque mot doit s'y trouver, dans n'importe quel ordre
            ->where(static function ($q) use ($words): void {
                foreach ($words as $word) {
                    $q->where('search_name', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            })
            ->orderBy('landmarks.name')->limit(8)->get(['landmarks.id', 'landmarks.name', 'cities.name as city']);

        return new JsonResponse(['data' => $found->toArray()]);
    }
}
