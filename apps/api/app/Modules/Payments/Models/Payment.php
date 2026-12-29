<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Une demande de paiement.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentIssue;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $order_id
 * @property string $provider
 * @property string $merchant_reference
 * @property string|null $provider_reference
 * @property string|null $pay_url_encrypted
 * @property int $asked_amount
 * @property int $amount
 * @property int|null $debited_amount
 * @property int|null $provider_fee
 * @property PaymentStatus $status
 * @property PaymentIssue|null $issue
 * @property CarbonImmutable|null $confirmed_at
 * @property int $checks
 * @property CarbonImmutable|null $next_check_at
 * @property CarbonImmutable $created_at
 * @property-read Order $order
 */
final class Payment extends Model
{
    protected $attributes = ['status' => 'started', 'checks' => 0];

    protected $hidden = ['pay_url_encrypted'];

    protected $casts = [
        'status' => PaymentStatus::class, 'issue' => PaymentIssue::class, 'pay_url_encrypted' => 'encrypted', 'confirmed_at' => 'immutable_datetime', 'next_check_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime',
        'asked_amount' => 'integer', 'amount' => 'integer', 'debited_amount' => 'integer', 'provider_fee' => 'integer',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
