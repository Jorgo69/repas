<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Boutique d'une personne. Son nom est public, son lieu jamais.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:52
 */

declare(strict_types=1);

namespace App\Modules\Shops\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Shops\Enums\ShopStatus;
use App\Shared\Database\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $photo_file_id
 * @property string $city_id
 * @property string $place_description
 * @property string|null $landmark_id
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string $delivery_prices
 * @property int|null $max_delivery_distance_m
 * @property ShopStatus $status
 * @property string|null $status_reason
 * @property bool $is_hidden
 * @property-read City $city
 * @property-read Landmark|null $landmark
 * @property-read User $user
 */
final class Shop extends Model
{
    protected $casts = ['status' => ShopStatus::class, 'latitude' => 'float', 'longitude' => 'float', 'is_hidden' => 'boolean'];

    protected $attributes = ['status' => 'incomplete', 'delivery_prices' => 'platform', 'is_hidden' => false];

    /** Tient à jour le nom sans accents, pour la recherche. */
    protected static function booted(): void
    {
        self::saving(static fn (self $row) => $row->setAttribute('search_name', Str::limit(Str::lower(Str::ascii($row->name)), 60, '')));
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<Landmark, $this> */
    public function landmark(): BelongsTo
    {
        return $this->belongsTo(Landmark::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Le public peut la voir. */
    public function isPublic(): bool
    {
        return $this->status === ShopStatus::Approved && ! $this->is_hidden;
    }
}
