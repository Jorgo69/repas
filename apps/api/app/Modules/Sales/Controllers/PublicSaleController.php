<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Pages publiques : recherche, vente, boutique, prix de livraison, image à partager.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

declare(strict_types=1);

namespace App\Modules\Sales\Controllers;

use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Services\Distance;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Queries\SearchDishes;
use App\Modules\Sales\Queries\ShowcaseOf;
use App\Modules\Sales\Services\SaleView;
use App\Modules\Sales\Services\ShareImage;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\DeliveryPrices;
use App\Shared\Bus\QueryBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

final class PublicSaleController
{
    public function __construct(private readonly SaleView $view) {}

    /**
     * Cherche un plat à commander. En POST : une position ne doit pas rester dans une adresse.
     *
     * @response array{exact: bool, days: list<array{date: string, dishes: list<array{sale_dish_id: string, sale_slug: string, name: string, photo: array{small: string, medium: string|null, large: string|null}|null, price: int, left: int, shop_name: string, shop_slug: string, city: string, closes_at: string, distance_m: int|null}>}>}
     */
    public function search(Request $request, QueryBus $queries): JsonResponse
    {
        $data = $request->validate(['q' => 'nullable|string|max:60', 'day' => 'nullable|date_format:Y-m-d', 'city_id' => 'nullable|uuid', 'category_id' => 'nullable|uuid', 'latitude' => 'nullable|required_with:longitude|numeric|between:6,13', 'longitude' => 'nullable|required_with:latitude|numeric|between:0.5,4']);
        $near = isset($data['latitude']) ? [(float) $data['latitude'], (float) $data['longitude']] : null;

        return new JsonResponse($queries->dispatch(new SearchDishes(trim($data['q'] ?? ''), $data['day'] ?? null, $data['city_id'] ?? null, $data['category_id'] ?? null, $near)));
    }

    /**
     * Vitrine de l'accueil : catégories et vendeuses qui prennent des commandes en ce moment.
     *
     * @response array{categories: list<array{id: string, name: string, photo: array{small: string, medium: string|null, large: string|null}|null}>, shops: list<array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null, rating: array{average: float, count: int}|null, dishes: int, closes_at: string}>}
     */
    public function showcase(Request $request, QueryBus $queries): JsonResponse
    {
        $data = $request->validate(['city_id' => 'nullable|uuid']);

        return new JsonResponse($queries->dispatch(new ShowcaseOf($data['city_id'] ?? null)));
    }

    /**
     * Page d'une vente.
     *
     * @response array{slug: string, state: 'open'|'paused'|'closed'|'cancelled', opens_at: string, closes_at: string, allows_pickup: bool, allows_delivery: bool, slots: list<array{id: string, starts_at: string, ends_at: string}>, shop: array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null, rating: array{average: float, count: int}|null}, dishes: list<array{id: string, dish_id: string, name: string, description: string|null, category: array{id: string, name: string}, photo: array{small: string, medium: string|null, large: string|null}|null, price: int, left: int, max_per_customer: int|null, option_groups: list<array{id: string, name: string, min_choices: int, max_choices: int, options: list<array{id: string, name: string, extra_price: int, sold_out: bool}>}>}>, next_sale: array{slug: string|null, opens_at: string}|null}
     */
    public function show(string $slug): JsonResponse
    {
        return new JsonResponse($this->view->public($this->sale($slug)));
    }

    /**
     * Page d'une boutique, avec ses ventes ouvertes.
     *
     * @response array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null, rating: array{average: float, count: int}|null, id: string, reviews: list<array{id: string, score: int, name: string, comment: string|null, reply: string|null, at: string}>, sales: list<array{slug: string, state: 'open'|'paused'|'closed'|'cancelled', opens_at: string, closes_at: string, allows_pickup: bool, allows_delivery: bool, slots: list<array{id: string, starts_at: string, ends_at: string}>, dishes: list<array{id: string, dish_id: string, name: string, description: string|null, photo: array{small: string, medium: string|null, large: string|null}|null, price: int, left: int}>}>, next_sale: array{slug: string|null, opens_at: string}|null}
     */
    public function shop(string $slug): JsonResponse
    {
        $shop = Shop::query()->with('city')->where('slug', $slug)->where('status', ShopStatus::Approved)->where('is_hidden', false)->first() ?? throw new ApiException(ErrorCode::NotFound);

        return new JsonResponse($this->view->shopPage($shop));
    }

    /**
     * Prix de livraison d'une vente pour un lieu. La distance est arrondie : elle ne situe pas la boutique.
     *
     * @response array{price: int|null, distance_m: int}
     */
    public function quote(Request $request, DeliveryPrices $prices): JsonResponse
    {
        $data = $request->validate(['sale_slug' => 'required|string|max:90', 'landmark_id' => 'nullable|required_without:latitude|uuid', 'latitude' => 'nullable|required_with:longitude|numeric|between:6,13', 'longitude' => 'nullable|required_with:latitude|numeric|between:0.5,4']);
        $sale = $this->sale($data['sale_slug']);
        $from = $prices->origin($sale->shop);
        if (! $sale->allows_delivery || $from === null) {
            throw new ApiException(ErrorCode::WrongStep, 'Cette vente ne propose pas la livraison.');
        }
        $landmark = isset($data['latitude']) ? null : Landmark::query()->where('is_active', true)->findOrFail($data['landmark_id']);
        $meters = Distance::meters($from[0], $from[1], (float) ($landmark->latitude ?? $data['latitude']), (float) ($landmark->longitude ?? $data['longitude']));

        return new JsonResponse(['price' => $prices->price($sale->shop, $meters), 'distance_m' => Distance::rounded($meters)]);
    }

    /** Image d'une vente : « status » en hauteur, « link » pour l'aperçu d'un lien. */
    public function image(ShareImage $images, string $slug, string $format): Response
    {
        /** @var 'status'|'link' $format */
        $sale = $this->sale($slug)->load(['shop', 'slots', 'dishes.dish.template']);
        $version = md5($sale->updated_at.$sale->dishes->max('updated_at').$sale->dishes->max('dish.updated_at'));
        // Dessinée une fois par changement, pas à chaque partage
        $image = base64_decode(Cache::remember("vente:{$sale->id}:{$format}:{$version}", now()->addHour(), static fn (): string => base64_encode($images->draw($sale, $format))));

        return new Response($image, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=600']);
    }

    /** Vente que le public a le droit de voir : déjà ouverte un jour, dans une boutique visible. */
    private function sale(string $slug): Sale
    {
        $sale = Sale::query()->with('shop')->where('slug', $slug)->whereNotNull('opened_at')->first();

        return $sale !== null && $sale->shop->isPublic() ? $sale : throw new ApiException(ErrorCode::NotFound);
    }
}
