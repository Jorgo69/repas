<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Vente : des plats, une période de commande et des créneaux de remise.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Shops\Models\Shop;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $shop_id
 * @property string $slug
 * @property CarbonImmutable $opens_at
 * @property CarbonImmutable $closes_at
 * @property bool $allows_pickup
 * @property bool $allows_delivery
 * @property SaleStatus $status
 * @property string|null $cancel_reason
 * @property string|null $weekly_plan_id
 * @property string|null $week_start
 * @property bool $is_custom
 * @property CarbonImmutable|null $opened_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Shop $shop
 * @property-read WeeklyPlan|null $plan
 * @property-read Collection<int, SaleDish> $dishes
 * @property-read Collection<int, SaleSlot> $slots
 */
final class Sale extends Model
{
    protected $casts = ['status' => SaleStatus::class, 'opens_at' => 'immutable_datetime', 'closes_at' => 'immutable_datetime', 'opened_at' => 'immutable_datetime', 'allows_pickup' => 'boolean', 'allows_delivery' => 'boolean', 'is_custom' => 'boolean'];

    /** @return BelongsTo<Shop, $this> */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /** @return BelongsTo<WeeklyPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(WeeklyPlan::class, 'weekly_plan_id');
    }

    /** @return HasMany<SaleDish, $this> */
    public function dishes(): HasMany
    {
        return $this->hasMany(SaleDish::class)->orderBy('position');
    }

    /** @return HasMany<SaleSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(SaleSlot::class)->orderBy('starts_at');
    }

    /** On peut commander maintenant. L'heure compte même si l'horloge est en retard. */
    public function takesOrders(): bool
    {
        return $this->status === SaleStatus::Open && $this->closes_at->isFuture() && $this->shop->isPublic();
    }

    /** Rien n'a encore été montré au public : tout peut changer. */
    public function isUpcoming(): bool
    {
        return in_array($this->status, [SaleStatus::Draft, SaleStatus::Ready], true);
    }
}
