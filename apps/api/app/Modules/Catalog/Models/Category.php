<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Catégorie de plats.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\CategoryStatus;
use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string $name
 * @property int $position
 * @property CategoryStatus $status
 * @property string|null $proposed_by_shop_id
 */
final class Category extends Model
{
    protected $casts = ['status' => CategoryStatus::class];
}
