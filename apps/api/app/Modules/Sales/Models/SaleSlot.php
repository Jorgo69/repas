<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Créneau de livraison ou de retrait.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Shared\Database\Model;
use Carbon\CarbonImmutable;

/**
 * @property string $id
 * @property string $sale_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 */
final class SaleSlot extends Model
{
    public $timestamps = false;

    protected $casts = ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
}
