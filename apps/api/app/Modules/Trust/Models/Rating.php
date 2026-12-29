<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Avis d'un client sur une commande livrée.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Models;

use App\Modules\Orders\Models\Order;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $order_id
 * @property string $shop_id
 * @property int $score
 * @property string|null $comment
 * @property string|null $shop_reply
 * @property bool $is_hidden
 * @property CarbonImmutable $created_at
 * @property-read Order $order
 */
final class Rating extends Model
{
    protected $casts = ['score' => 'integer', 'is_hidden' => 'boolean', 'created_at' => 'immutable_datetime'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
