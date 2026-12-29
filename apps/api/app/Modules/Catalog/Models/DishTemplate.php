<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Plat modèle préparé par l'équipe : la vendeuse part de lui.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string $category_id
 * @property string $name
 * @property string|null $photo_file_id
 * @property int|null $suggested_price
 * @property list<array{name: string, min_choices: int, max_choices: int, options: list<array{name: string, extra_price: int}>}> $option_groups
 * @property bool $is_active
 */
final class DishTemplate extends Model
{
    protected $casts = ['option_groups' => 'array', 'is_active' => 'boolean'];
}
