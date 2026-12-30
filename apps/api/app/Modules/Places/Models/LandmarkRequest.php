<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Un lieu qui manque : cherché sans résultat, ou proposé par une vendeuse.
 */

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Shared\Database\Model;

/**
 * @property string $id
 * @property string|null $shop_id
 * @property string|null $city_id
 * @property string $name
 * @property string|null $note
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int $times
 * @property string $status
 * @property string|null $landmark_id
 */
final class LandmarkRequest extends Model
{
    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'times' => 'integer'];
}
