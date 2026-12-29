<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Nouvelle date proposée à un client.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Modules\Sales\Models\SaleSlot;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $order_id
 * @property string $new_slot_id
 * @property string $reason
 * @property 'accepted'|'refused'|null $answer
 * @property CarbonImmutable $answer_before
 * @property-read SaleSlot $slot
 */
final class DateChange extends Model
{
    protected $casts = ['answer_before' => 'immutable_datetime'];

    /** @return BelongsTo<SaleSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(SaleSlot::class, 'new_slot_id');
    }
}
