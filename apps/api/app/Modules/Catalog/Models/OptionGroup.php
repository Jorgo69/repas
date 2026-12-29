<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Groupe d'options d'un plat : accompagnements, à retirer, portion.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $dish_id
 * @property string $name
 * @property int $min_choices
 * @property int $max_choices
 * @property-read Collection<int, Option> $options
 */
final class OptionGroup extends Model
{
    /** @return HasMany<Option, $this> choix en vigueur, dans l'ordre */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->where('is_archived', false)->orderBy('position');
    }
}
