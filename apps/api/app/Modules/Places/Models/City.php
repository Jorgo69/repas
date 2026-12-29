<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ville où l'on peut vendre et commander.
 */

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string $name
 * @property bool $is_open
 */
final class City extends Model
{
    protected $casts = ['is_open' => 'boolean'];
}
