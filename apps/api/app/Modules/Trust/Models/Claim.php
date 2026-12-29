<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Problème signalé par un client sur sa commande.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Trust\Enums\ClaimStatus;
use App\Modules\Trust\Enums\ClaimType;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $order_id
 * @property ClaimType $type
 * @property string $description
 * @property 'partial_refund'|'full_refund'|'new_dish' $wish
 * @property int|null $wished_amount
 * @property string|null $shop_answer
 * @property CarbonImmutable $shop_answer_before
 * @property CarbonImmutable|null $shop_answered_at
 * @property ClaimStatus $status
 * @property 'refund'|'new_dish'|null $outcome
 * @property int|null $refund_amount
 * @property string|null $decision_reason
 * @property CarbonImmutable $created_at
 * @property-read Order $order
 */
final class Claim extends Model
{
    protected $casts = ['type' => ClaimType::class, 'status' => ClaimStatus::class, 'wished_amount' => 'integer', 'refund_amount' => 'integer', 'shop_answer_before' => 'immutable_datetime', 'shop_answered_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
