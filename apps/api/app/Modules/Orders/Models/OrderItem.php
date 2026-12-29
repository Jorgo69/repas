<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Un plat commandé, avec le nom et le prix du jour.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $order_id
 * @property string $sale_dish_id
 * @property string $dish_name
 * @property int $unit_price
 * @property int $quantity
 * @property-read Collection<int, OrderItemOption> $options
 */
final class OrderItem extends Model
{
    public $timestamps = false;

    protected $casts = ['unit_price' => 'integer'];

    /** @return HasMany<OrderItemOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(OrderItemOption::class)->orderBy('id');
    }
}
