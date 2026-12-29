<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Un choix, avec son supplément de prix.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string $option_group_id
 * @property string $name
 * @property int $extra_price
 */
final class Option extends Model
{
    protected $casts = ['extra_price' => 'integer'];
}
