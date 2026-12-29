<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Repère connu : marché, carrefour, pharmacie. Il donne une distance quand il n'y a pas de GPS.
 */

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Shared\Database\Model;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $city_id
 * @property string $name
 * @property float $latitude
 * @property float $longitude
 * @property bool $is_active
 */
final class Landmark extends Model
{
    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];

    /** Le nom de recherche suit toujours le nom. */
    protected static function booted(): void
    {
        self::saving(static function (Landmark $landmark): void {
            $landmark->setAttribute('search_name', self::searchable($landmark->name));
        });
    }

    /** « Étoile Rouge » devient « etoile rouge ». */
    public static function searchable(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }
}
