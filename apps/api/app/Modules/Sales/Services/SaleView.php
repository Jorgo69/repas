<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Forme des réponses sur une vente, pour le public et pour la vendeuse.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Services\DishView;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use App\Modules\Sales\Models\SaleSlot;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\ShopView;
use App\Modules\Trust\Services\Ratings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class SaleView
{
    public function __construct(private readonly DishView $dishes, private readonly ShopView $shops, private readonly Ratings $ratings) {}

    /** @return array<string, mixed> page publique d'une vente */
    public function public(Sale $sale): array
    {
        $sale->loadMissing(['shop.city', 'slots', 'dishes.dish']);
        $visible = $sale->dishes->filter(static fn (SaleDish $line): bool => $line->dish->status->value === 'active');
        $views = $this->views($visible);
        $soldOut = $this->soldOut($sale);

        return [
            'slug' => $sale->slug, 'state' => $this->state($sale), 'opens_at' => $sale->opens_at->toIso8601ZuluString(), 'closes_at' => $sale->closes_at->toIso8601ZuluString(),
            'allows_pickup' => $sale->allows_pickup, 'allows_delivery' => $sale->allows_delivery, 'slots' => $this->slots($sale), 'shop' => $this->shop($sale->shop),
            'dishes' => array_values($visible->map(static fn (SaleDish $line): array => [
                ...$views[$line->dish_id], 'id' => $line->id, 'dish_id' => $line->dish_id, 'price' => $line->price, 'left' => $line->left(), 'max_per_customer' => $line->max_per_customer,
                'option_groups' => array_map(static fn (array $group): array => [...$group, 'options' => array_map(static fn (array $option): array => [...$option, 'sold_out' => isset($soldOut[$option['id']])], $group['options'])], $views[$line->dish_id]['option_groups']),
            ])->all()),
            'next_sale' => $this->nextSale($sale->shop, $sale->id),
        ];
    }

    /** @return array<string, mixed> page publique d'une boutique */
    public function shopPage(Shop $shop): array
    {
        $sales = Sale::query()->with(['slots', 'dishes.dish'])->where('shop_id', $shop->id)->where('status', SaleStatus::Open)->where('closes_at', '>', now())->orderBy('closes_at')->get();

        return [...$this->shop($shop), 'id' => $shop->id, 'reviews' => $this->ratings->latest($shop->id), 'sales' => $sales->map(fn (Sale $sale): array => $this->public($sale->setRelation('shop', $shop)))->all(), 'next_sale' => $this->nextSale($shop, null)];
    }

    /** @return array<string, mixed> vente vue par sa vendeuse */
    public function mine(Sale $sale): array
    {
        $sale->loadMissing(['slots', 'dishes.dish', 'plan']);
        $views = $this->views($sale->dishes);

        return [
            'id' => $sale->id, 'slug' => $sale->slug, 'status' => $sale->status->value, 'opens_at' => $sale->opens_at->toIso8601ZuluString(), 'closes_at' => $sale->closes_at->toIso8601ZuluString(),
            'allows_pickup' => $sale->allows_pickup, 'allows_delivery' => $sale->allows_delivery, 'cancel_reason' => $sale->cancel_reason, 'is_custom' => $sale->is_custom,
            'plan' => $sale->plan === null ? null : ['id' => $sale->plan->id, 'name' => $sale->plan->name], 'week_start' => $sale->week_start,
            // La vendeuse voit aussi les jours qu'elle a déplacés
            'slots' => array_values($sale->slots->map(static fn (SaleSlot $slot): array => ['id' => $slot->id, 'starts_at' => $slot->starts_at->toIso8601ZuluString(), 'ends_at' => $slot->ends_at->toIso8601ZuluString(), 'is_closed' => $slot->is_closed])->all()),
            'dishes' => array_values($sale->dishes->map(static fn (SaleDish $line): array => [
                'id' => $line->id, 'dish_id' => $line->dish_id, 'name' => $line->dish->name, 'photo' => $views[$line->dish_id]['photo'], 'price' => $line->price, 'max_quantity' => $line->max_quantity,
                'max_per_customer' => $line->max_per_customer, 'taken_quantity' => $line->taken_quantity, 'option_groups' => $views[$line->dish_id]['option_groups'],
            ])->all()),
            'sold_out_options' => array_keys($this->soldOut($sale)),
        ];
    }

    /** Étape racontée au client. */
    private function state(Sale $sale): string
    {
        return match (true) {
            $sale->takesOrders() => 'open',
            $sale->status === SaleStatus::Paused && $sale->closes_at->isFuture() => 'paused',
            $sale->status === SaleStatus::Cancelled => 'cancelled',
            default => 'closed',
        };
    }

    /** @return array{name: string, slug: string, city: string, photo: array{small: string, medium: string|null, large: string|null}|null, rating: array{average: float, count: int}|null} */
    private function shop(Shop $shop): array
    {
        return ['name' => $shop->name, 'slug' => $shop->slug, 'city' => $shop->city->name, 'photo' => $this->shops->photo($shop), 'rating' => $this->ratings->summary($shop->id)];
    }

    /**
     * Jours encore proposés aux clients.
     *
     * @return list<array{id: string, starts_at: string, ends_at: string}>
     */
    private function slots(Sale $sale): array
    {
        return array_values($sale->slots->where('is_closed', false)->map(static fn (SaleSlot $slot): array => ['id' => $slot->id, 'starts_at' => $slot->starts_at->toIso8601ZuluString(), 'ends_at' => $slot->ends_at->toIso8601ZuluString()])->all());
    }

    /**
     * Une autre vente ouverte, sinon la date de la prochaine.
     *
     * @return array{slug: string|null, opens_at: string}|null
     */
    private function nextSale(Shop $shop, ?string $exceptId): ?array
    {
        $next = Sale::query()->where('shop_id', $shop->id)->whereKeyNot($exceptId ?? '00000000-0000-0000-0000-000000000000')->where('closes_at', '>', now())
            ->whereIn('status', [SaleStatus::Open, SaleStatus::Ready])->orderByRaw("status <> 'open'")->orderBy('opens_at')->first();

        // Une vente pas encore ouverte n'a pas de page : on donne seulement sa date
        return $next === null ? null : ['slug' => $next->status === SaleStatus::Open ? $next->slug : null, 'opens_at' => $next->opens_at->toIso8601ZuluString()];
    }

    /**
     * @param  Collection<int, SaleDish>  $lines
     * @return array<string, array{id: string, name: string, description: string|null, category: array{id: string, name: string}, photo: array{small: string, medium: string|null, large: string|null}|null, option_groups: list<array{id: string, name: string, min_choices: int, max_choices: int, options: list<array{id: string, name: string, extra_price: int}>}>}>
     */
    private function views(Collection $lines): array
    {
        /** @var Collection<int, Dish> $dishes */
        $dishes = new Collection($lines->map(static fn (SaleDish $line): Dish => $line->dish)->values()->all());

        return $this->dishes->public($dishes);
    }

    /** @return array<string, true> options épuisées de cette vente */
    private function soldOut(Sale $sale): array
    {
        return array_fill_keys(DB::table('sale_sold_out_options')->where('sale_id', $sale->id)->pluck('option_id')->all(), true);
    }
}
