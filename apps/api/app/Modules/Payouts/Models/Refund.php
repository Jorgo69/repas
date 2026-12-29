<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Remboursement dû à un client, envoyé à la main.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Enums\RefundStatus;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $reference
 * @property string $order_id
 * @property RefundCause $cause
 * @property int $payment_fee_kept
 * @property int $send_fee_amount
 * @property int $amount
 * @property int $charged_to_shop
 * @property RefundStatus $status
 * @property string|null $decided_by_staff_id
 * @property-read Order $order
 * @property string|null $taken_by_staff_id
 * @property string|null $sent_reference
 * @property string|null $proof_file_id
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable $created_at
 */
final class Refund extends Model
{
    protected $casts = ['amount' => 'integer', 'payment_fee_kept' => 'integer', 'send_fee_amount' => 'integer', 'charged_to_shop' => 'integer', 'cause' => RefundCause::class, 'status' => RefundStatus::class, 'sent_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
