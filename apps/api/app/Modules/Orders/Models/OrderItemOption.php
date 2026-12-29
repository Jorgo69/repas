<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Un choix fait par le client, recopié avec son prix.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string $order_item_id
 * @property string|null $option_id
 * @property string $group_name
 * @property string $option_name
 * @property int $extra_price
 */
final class OrderItemOption extends Model
{
    public $timestamps = false;

    protected $casts = ['extra_price' => 'integer'];
}
