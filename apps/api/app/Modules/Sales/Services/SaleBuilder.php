<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Écrit les plats et les créneaux d'une vente ou d'une semaine type, après contrôle.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Catalog\Enums\DishStatus;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\DeliveryPrices;
use App\Shared\Errors\ApiException;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * @phpstan-type DishLine array{dish_id: string, price: int, max_quantity: int, max_per_customer?: int|null}
 */
final class SaleBuilder
{
    public function __construct(private readonly DeliveryPrices $prices, private readonly Settings $settings) {}

    /**
     * Refuse ce qui bloquerait un client plus tard : plat retiré, sans photo, livraison sans point de départ.
     *
     * @param  list<DishLine>  $lines
     *
     * @throws ApiException 422
     */
    public function check(Shop $shop, array $lines, bool $pickup, bool $delivery): void
    {
        $dishes = Dish::query()->with('template')->where('shop_id', $shop->id)->where('status', DishStatus::Active)->findMany(array_column($lines, 'dish_id'))->keyBy('id');
        $photos = StoredFile::query()->whereIn('id', $dishes->pluck('photo_file_id')->filter())->where('review_state', '<>', ReviewState::Refused)->pluck('id')->flip();
        foreach ($lines as $i => $line) {
            $dish = $dishes->get($line['dish_id']) ?? throw ApiException::field("dishes.{$i}.dish_id", 'Ce plat n’est plus en vente.');
            if (! $photos->has($dish->photo_file_id ?? '') && $dish->template?->photo_file_id === null) {
                throw ApiException::field("dishes.{$i}.dish_id", "Ajoutez d’abord une photo à « {$dish->name} ».");
            }
        }
        if (! $pickup && ! $delivery) {
            throw ApiException::field('allows_pickup', 'Choisissez la livraison, le retrait, ou les deux.');
        }
        if ($delivery && ($this->prices->origin($shop) === null || $this->prices->of($shop) === [])) {
            throw ApiException::field('allows_delivery', 'Pour livrer, ajoutez un repère ou votre position dans votre boutique.');
        }
    }

    /**
     * Refuse des dates impossibles.
     *
     * @param  list<array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}>  $slots
     *
     * @throws ApiException 422
     */
    public function checkDates(CarbonImmutable $opens, CarbonImmutable $closes, array $slots): void
    {
        if ($closes->lessThanOrEqualTo($opens)) {
            throw ApiException::field('closes_at', 'La fin des commandes doit venir après l’ouverture.');
        }
        $minutes = $this->settings->int('min_order_minutes');
        foreach ($slots as $i => $slot) {
            if ($slot['ends_at']->lessThanOrEqualTo($slot['starts_at'])) {
                throw ApiException::field("slots.{$i}.ends_at", 'L’heure de fin doit venir après le début.');
            }
            if ($slot['starts_at']->lessThan($closes->addMinutes($minutes))) {
                throw ApiException::field("slots.{$i}.starts_at", "Laissez au moins {$minutes} min entre la fin des commandes et la remise.");
            }
        }
    }

    /**
     * Écrit les plats. Un plat déjà commandé ne peut ni partir, ni passer sous ce qui est pris.
     *
     * @param  list<DishLine>  $lines
     *
     * @throws ApiException 422
     */
    public function writeDishes(Sale $sale, array $lines): void
    {
        // Verrou : une commande au même instant attend, puis lit les nouveaux maximums
        $known = SaleDish::query()->where('sale_id', $sale->id)->lockForUpdate()->get()->keyBy('dish_id');
        $kept = array_column($lines, 'dish_id');
        foreach ($known->reject(static fn (SaleDish $row): bool => in_array($row->dish_id, $kept, true)) as $gone) {
            if ($gone->taken_quantity > 0) {
                throw ApiException::field('dishes', 'Un plat déjà commandé ne peut pas être enlevé. Baissez plutôt son maximum.');
            }
            $gone->delete();
        }
        foreach ($lines as $i => $line) {
            $row = $known->get($line['dish_id']) ?? new SaleDish(['sale_id' => $sale->id, 'dish_id' => $line['dish_id']]);
            if ($line['max_quantity'] < $row->taken_quantity) {
                throw ApiException::field("dishes.{$i}.max_quantity", "Déjà {$row->taken_quantity} commandé".($row->taken_quantity > 1 ? 's.' : '.'));
            }
            $row->fill(['price' => $line['price'], 'max_quantity' => $line['max_quantity'], 'max_per_customer' => $line['max_per_customer'] ?? null, 'position' => $i])->save();
        }
    }

    /**
     * Remplace les créneaux d'une vente encore jamais ouverte.
     *
     * @param  list<array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}>  $slots
     */
    public function writeSlots(Sale $sale, array $slots): void
    {
        $sale->slots()->delete();
        foreach ($slots as $slot) {
            $sale->slots()->create($slot);
        }
        $sale->unsetRelation('slots');
    }

    /** Lien court et parlant : « chez-afi-7k2p9 ». */
    public function slug(Shop $shop): string
    {
        do {
            $slug = $shop->slug.'-'.Str::lower(Str::random(5));
        } while (Sale::query()->where('slug', $slug)->exists());

        return $slug;
    }
}
