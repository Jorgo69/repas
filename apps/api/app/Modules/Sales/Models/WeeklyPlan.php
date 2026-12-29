<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Semaine type : réglée une fois, elle crée une vente chaque semaine (décision 18).
 */

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Shops\Models\Shop;
use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $shop_id
 * @property string $name
 * @property int $opens_day
 * @property string $opens_time
 * @property int $closes_day
 * @property string $closes_time
 * @property bool $allows_pickup
 * @property bool $allows_delivery
 * @property string $status
 * @property string|null $paused_until
 * @property-read Shop $shop
 */
final class WeeklyPlan extends Model
{
    protected $attributes = ['status' => 'active'];

    protected $casts = ['allows_pickup' => 'boolean', 'allows_delivery' => 'boolean', 'opens_day' => 'integer', 'closes_day' => 'integer'];

    /** @return BelongsTo<Shop, $this> */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
