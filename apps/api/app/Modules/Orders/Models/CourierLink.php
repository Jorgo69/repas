<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Lien donné à un livreur : ses commandes du jour, pour un temps court.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Modules\Sales\Models\Sale;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $sale_id
 * @property string $courier_name
 * @property string|null $courier_phone
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $revoked_at
 * @property-read Sale $sale
 */
final class CourierLink extends Model
{
    protected $hidden = ['token_hash'];

    protected $casts = ['expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
