<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Espace vendeuse : sa fiche, sa pièce, ses numéros de retrait, ses prix de livraison.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Controllers;

use App\Modules\Places\Services\ModelPrices;
use App\Modules\Shops\Commands\AddPayoutAccount;
use App\Modules\Shops\Commands\SaveShop;
use App\Modules\Shops\Commands\SendIdentity;
use App\Modules\Shops\Enums\Network;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\DeliveryPrices;
use App\Modules\Shops\Services\MyShop;
use App\Modules\Shops\Services\ShopView;
use App\Shared\Bus\CommandBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class MyShopController
{
    public function __construct(private readonly CommandBus $commands, private readonly MyShop $mine, private readonly ShopView $view) {}

    /**
     * Ma boutique.
     *
     * @response array{id: string, name: string, slug: string, photo: array{small: string, medium: string|null, large: string|null}|null, city: array{id: string, name: string}, place_description: string, landmark: array{id: string, name: string}|null, has_position: bool, status: 'incomplete'|'to_review'|'to_fix'|'approved'|'refused'|'suspended', status_reason: string|null, has_identity: bool, delivery_prices: 'platform'|'own', max_delivery_distance_m: int|null, payout_accounts: list<array{id: string, network: 'mtn'|'moov'|'celtiis', last4: string, holder_name: string, usable_from: string, is_default: bool}>}
     */
    public function show(): JsonResponse
    {
        return new JsonResponse($this->view->mine($this->mine->get()));
    }

    /**
     * Ouvre sa boutique.
     *
     * @status 201
     *
     * @response array{id: string, slug: string}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:60', 'city_id' => ['required', 'uuid', $this->openCity()],
            'place_description' => 'required|string|min:5|max:300', ...$this->placeRules(),
        ]);
        /** @var Shop $shop */
        $shop = $this->commands->dispatch(new SaveShop($this->mine->userId(), $data, true));

        return new JsonResponse(['id' => $shop->id, 'slug' => $shop->slug], 201);
    }

    /**
     * Change sa fiche.
     *
     * @response array{saved: true}
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'string|min:2|max:60', 'city_id' => ['uuid', $this->openCity()], 'place_description' => 'string|min:5|max:300',
            'photo_file_id' => 'nullable|uuid', 'max_delivery_distance_m' => 'nullable|integer|between:500,60000', ...$this->placeRules(),
        ]);
        $this->commands->dispatch(new SaveShop($this->mine->userId(), $data, false));

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Envoie sa pièce et accepte les conditions.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function identity(Request $request): JsonResponse
    {
        $data = $request->validate(['file_id' => 'required|uuid', 'full_name' => 'required|string|min:3|max:80', 'accept_terms' => 'required|accepted']);
        $this->commands->dispatch(new SendIdentity($this->mine->get(), $data['file_id'], $data['full_name']));

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Ajoute un numéro de retrait, qui devient celui utilisé.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function addPayoutAccount(Request $request): JsonResponse
    {
        $data = $request->validate(['network' => ['required', Rule::enum(Network::class)], 'phone' => 'required|string|max:30', 'holder_name' => 'required|string|min:3|max:80']);
        $this->commands->dispatch(new AddPayoutAccount($this->mine->get(), Network::from($data['network']), $data['phone'], $data['holder_name']));

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Mes prix de livraison, à côté des modèles.
     *
     * @response array{source: 'platform'|'own', max_delivery_distance_m: int|null, models: list<array{max_distance_m: int, price: int}>, own: list<array{max_distance_m: int, price: int}>}
     */
    public function deliveryPrices(DeliveryPrices $prices, ModelPrices $models): JsonResponse
    {
        $shop = $this->mine->get();

        return new JsonResponse(['source' => $shop->delivery_prices, 'max_delivery_distance_m' => $shop->max_delivery_distance_m, 'models' => $models->of($shop->city_id), 'own' => $prices->own($shop)]);
    }

    /**
     * Met ses propres prix de livraison.
     *
     * @response array{saved: true}
     */
    public function setDeliveryPrices(Request $request, DeliveryPrices $prices): JsonResponse
    {
        /** @var array{tiers: list<array{max_distance_m: int, price: int}>} $data */
        $data = $request->validate(['tiers' => 'required|array|min:1|max:12', 'tiers.*.max_distance_m' => 'required|integer|between:500,60000|distinct', 'tiers.*.price' => 'required|integer|between:0,50000']);
        $prices->useOwn($this->mine->get(), $data['tiers']);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Revient aux prix modèles.
     *
     * @response array{saved: true}
     */
    public function resetDeliveryPrices(): JsonResponse
    {
        $this->mine->get()->update(['delivery_prices' => 'platform']);

        return new JsonResponse(['saved' => true]);
    }

    /** @return array<string, string> repère et GPS, tous deux facultatifs */
    private function placeRules(): array
    {
        return ['landmark_id' => 'nullable|uuid', 'latitude' => 'nullable|required_with:longitude|numeric|between:6,13', 'longitude' => 'nullable|required_with:latitude|numeric|between:0.5,4'];
    }

    /** Ville ouverte seulement. */
    private function openCity(): Exists
    {
        return Rule::exists('cities', 'id')->where('is_open', true);
    }
}
