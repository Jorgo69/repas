<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Plat d'une boutique.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:52
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\DishStatus;
use App\Modules\Shops\Models\Shop;
use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $shop_id
 * @property string $category_id
 * @property string|null $template_id
 * @property string $name
 * @property string|null $description
 * @property string|null $photo_file_id
 * @property int $price
 * @property DishStatus $status
 * @property-read Category $category
 * @property-read DishTemplate|null $template
 * @property-read Shop $shop
 * @property-read Collection<int, OptionGroup> $groups
 */
final class Dish extends Model
{
    protected $casts = ['status' => DishStatus::class, 'price' => 'integer'];

    /** Tient à jour le nom sans accents, pour la recherche. */
    protected static function booted(): void
    {
        self::saving(static fn (self $row) => $row->setAttribute('search_name', Str::limit(Str::lower(Str::ascii($row->name)), 80, '')));
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<DishTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(DishTemplate::class);
    }

    /** @return BelongsTo<Shop, $this> */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /** @return HasMany<OptionGroup, $this> groupes en vigueur, dans l'ordre */
    public function groups(): HasMany
    {
        return $this->hasMany(OptionGroup::class)->where('is_archived', false)->orderBy('position');
    }
}
