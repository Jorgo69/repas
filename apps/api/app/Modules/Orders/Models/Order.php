<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Une commande.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Places\Models\Landmark;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleSlot;
use App\Modules\Sales\Services\Calendar;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $reference
 * @property string $sale_id
 * @property string $slot_id
 * @property string|null $user_id
 * @property string $handover_code_encrypted
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string|null $receiver_name
 * @property string|null $receiver_phone
 * @property string $mode
 * @property bool $is_entered_by_shop
 * @property string|null $place_description
 * @property string|null $landmark_id
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int|null $distance_m
 * @property int $dishes_amount
 * @property int $delivery_amount
 * @property int $payment_fee_amount
 * @property int $total_amount
 * @property int $commission_amount
 * @property int $shop_amount
 * @property array<string, int> $rules
 * @property OrderStatus $status
 * @property CarbonImmutable|null $reserved_until
 * @property int $reservations
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $released_at
 * @property CarbonImmutable|null $call_requested_at
 * @property string|null $courier_link_id
 * @property string|null $delivery_problem
 * @property string|null $delivery_proof
 * @property CarbonImmutable $created_at
 * @property-read Sale $sale
 * @property-read SaleSlot $slot
 * @property-read Landmark|null $landmark
 * @property-read Collection<int, OrderItem> $items
 */
final class Order extends Model
{
    protected $hidden = ['handover_code_encrypted', 'tracking_token_hash'];

    protected $casts = [
        'status' => OrderStatus::class, 'rules' => 'array', 'reserved_until' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'delivered_at' => 'immutable_datetime', 'released_at' => 'immutable_datetime', 'call_requested_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime',
        'handover_code_encrypted' => 'encrypted', 'latitude' => 'float', 'longitude' => 'float',
        'is_entered_by_shop' => 'boolean', 'dishes_amount' => 'integer', 'delivery_amount' => 'integer', 'payment_fee_amount' => 'integer', 'total_amount' => 'integer', 'commission_amount' => 'integer', 'shop_amount' => 'integer',
    ];

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<SaleSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(SaleSlot::class);
    }

    /** @return BelongsTo<Landmark, $this> */
    public function landmark(): BelongsTo
    {
        return $this->belongsTo(Landmark::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    /** À temps : avant l'heure limite. Vente du jour même : tant que la cuisine n'a pas commencé. */
    public function canBeCancelledByCustomer(): bool
    {
        $day = static fn (CarbonImmutable $date): string => $date->setTimezone(Calendar::ZONE)->toDateString();

        return $this->status === OrderStatus::ToPay || ($this->status === OrderStatus::Paid && ($this->sale->closes_at->isFuture() || $day($this->sale->opens_at) === $day($this->slot->starts_at)));
    }

    /** Saisie par la vendeuse : le client n'a pas encore accepté les conditions. */
    public function mustAccept(): bool
    {
        return $this->is_entered_by_shop && $this->status === OrderStatus::ToPay && DB::table('consents')->where('order_id', $this->id)->doesntExist();
    }

    /** Modifiable au même prix, jusqu'à l'heure limite. */
    public function canBeChanged(): bool
    {
        return $this->status === OrderStatus::Paid && $this->sale->closes_at->isFuture() && in_array($this->sale->status, [SaleStatus::Open, SaleStatus::Paused], true);
    }

    /** Une phrase courte : « 2 Atassi, 1 Poulet ». */
    public function summary(): string
    {
        return $this->items->map(static fn (OrderItem $item): string => "{$item->quantity} {$item->dish_name}")->implode(', ');
    }
}
