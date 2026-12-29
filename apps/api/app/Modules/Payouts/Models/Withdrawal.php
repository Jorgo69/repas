<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Demande de retrait d'une boutique.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Models;

use App\Modules\Payouts\Enums\WithdrawalStatus;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $reference
 * @property string $shop_id
 * @property int $amount
 * @property int $fee_amount
 * @property int $net_amount
 * @property WithdrawalStatus $status
 * @property-read Shop $shop
 * @property-read PayoutAccount $payoutAccount
 * @property string|null $taken_by_staff_id
 * @property string|null $sent_reference
 * @property string|null $proof_file_id
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable $created_at
 */
final class Withdrawal extends Model
{
    protected $casts = ['amount' => 'integer', 'fee_amount' => 'integer', 'net_amount' => 'integer', 'status' => WithdrawalStatus::class, 'sent_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];

    /** @return BelongsTo<Shop, $this> */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /** @return BelongsTo<PayoutAccount, $this> */
    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class);
    }
}
