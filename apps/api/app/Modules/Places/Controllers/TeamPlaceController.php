<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Back-office : villes, repères et prix modèles de livraison.
 */

declare(strict_types=1);

namespace App\Modules\Places\Controllers;

use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Services\ModelPrices;
use App\Shared\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class TeamPlaceController
{
    public function __construct(private readonly Audit $audit, private readonly ModelPrices $prices) {}

    /**
     * Villes, avec leurs prix de livraison.
     *
     * @response array{data: list<array{id: string, name: string, is_open: bool, tiers: list<array{max_distance_m: int, price: int}>}>}
     */
    public function cities(): JsonResponse
    {
        return new JsonResponse(['data' => City::query()->orderBy('name')->get()->map(fn (City $city): array => ['id' => $city->id, 'name' => $city->name, 'is_open' => $city->is_open, 'tiers' => $this->prices->of($city->id)])->all()]);
    }

    /**
     * Ajoute une ville.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function addCity(Request $request): JsonResponse
    {
        $city = City::query()->create($request->validate(['name' => 'required|string|max:60|unique:cities,name', 'is_open' => 'boolean']));
        $this->audit->record('city.added', 'city', $city->id, ['nom' => $city->name]);

        return new JsonResponse(['id' => $city->id], 201);
    }

    /**
     * Ouvre, ferme ou renomme une ville.
     *
     * @response array{saved: true}
     */
    public function updateCity(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['name' => ['string', 'max:60', Rule::unique('cities', 'name')->ignore($id)], 'is_open' => 'boolean']);
        City::query()->findOrFail($id)->update($data);
        $this->audit->record('city.changed', 'city', $id, $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Remplace les prix modèles d'une ville. Les commandes déjà passées gardent le leur.
     *
     * @response array{saved: true}
     */
    public function setTiers(Request $request, string $id): JsonResponse
    {
        City::query()->findOrFail($id);
        /** @var array{tiers: list<array{max_distance_m: int, price: int}>} $data */
        $data = $request->validate(['tiers' => 'required|array|min:1|max:12', 'tiers.*.max_distance_m' => 'required|integer|between:500,60000|distinct', 'tiers.*.price' => 'required|integer|between:0,20000']);
        $this->prices->replace($id, $data['tiers'], (string) $request->user('staff')?->getAuthIdentifier());
        $this->audit->record('delivery_tiers.changed', 'city', $id, $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Repères d'une ville.
     *
     * @response array{data: list<array{id: string, city_id: string, name: string, latitude: float, longitude: float, is_active: bool}>}
     */
    public function landmarks(Request $request): JsonResponse
    {
        $data = $request->validate(['city_id' => 'nullable|uuid', 'q' => 'nullable|string|max:60']);
        $rows = Landmark::query()->when($data['city_id'] ?? null, static fn ($q, $city) => $q->where('city_id', $city))
            ->when($data['q'] ?? null, static fn ($q, $text) => $q->where('search_name', 'like', '%'.addcslashes(Landmark::searchable($text), '%_\\').'%'))
            ->orderBy('name')->limit(200)->get(['id', 'city_id', 'name', 'latitude', 'longitude', 'is_active']);

        return new JsonResponse(['data' => $rows->toArray()]);
    }

    /**
     * Ajoute un repère.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function addLandmark(Request $request): JsonResponse
    {
        $landmark = Landmark::query()->create($request->validate(['city_id' => 'required|uuid|exists:cities,id', ...$this->landmarkRules('required')]));

        return new JsonResponse(['id' => $landmark->id], 201);
    }

    /**
     * Corrige ou arrête un repère.
     *
     * @response array{saved: true}
     */
    public function updateLandmark(Request $request, string $id): JsonResponse
    {
        Landmark::query()->findOrFail($id)->update($request->validate(['is_active' => 'boolean', ...$this->landmarkRules('sometimes')]));

        return new JsonResponse(['saved' => true]);
    }

    /** @return array<string, string> règles communes ; la position doit être au Bénin */
    private function landmarkRules(string $presence): array
    {
        return ['name' => "{$presence}|string|max:100", 'latitude' => "{$presence}|numeric|between:6,13", 'longitude' => "{$presence}|numeric|between:0.5,4"];
    }
}
