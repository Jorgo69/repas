<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Plat dans une vente, avec son prix, son maximum et ce qui est déjà pris.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Catalog\Models\Dish;
use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $sale_id
 * @property string $dish_id
 * @property int $price
 * @property int $max_quantity
 * @property int|null $max_per_customer
 * @property int $taken_quantity
 * @property int $position
 * @property-read Dish $dish
 * @property-read Sale $sale
 */
final class SaleDish extends Model
{
    protected $attributes = ['taken_quantity' => 0];

    protected $casts = ['price' => 'integer'];

    /** @return BelongsTo<Dish, $this> */
    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** Portions encore libres. */
    public function left(): int
    {
        return max(0, $this->max_quantity - $this->taken_quantity);
    }
}
