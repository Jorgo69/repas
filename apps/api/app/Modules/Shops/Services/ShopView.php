<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Forme des réponses sur une boutique : la vendeuse voit tout, le public presque rien.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use Illuminate\Support\Facades\DB;

final class ShopView
{
    public function __construct(private readonly Photos $photos) {}

    /** @return array<string, mixed> */
    public function mine(Shop $shop): array
    {
        return [
            'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug, 'photo' => $this->photo($shop),
            'city' => ['id' => $shop->city_id, 'name' => $shop->city->name], 'place_description' => $shop->place_description,
            'landmark' => $shop->landmark === null ? null : ['id' => $shop->landmark->id, 'name' => $shop->landmark->name], 'has_position' => $shop->latitude !== null,
            'status' => $shop->status->value, 'status_reason' => $shop->status_reason,
            'has_identity' => DB::table('shop_reviews_by_team')->where('shop_id', $shop->id)->exists(),
            'delivery_prices' => $shop->delivery_prices, 'max_delivery_distance_m' => $shop->max_delivery_distance_m,
            'payout_accounts' => PayoutAccount::query()->where('shop_id', $shop->id)->orderByDesc('is_default')->orderByDesc('id')->get()->map(static fn (PayoutAccount $account): array => [
                'id' => $account->id, 'network' => $account->network->value, 'last4' => $account->phone_last4, 'holder_name' => $account->holder_name,
                'usable_from' => $account->usable_from->toIso8601ZuluString(), 'is_default' => $account->is_default,
            ])->all(),
        ];
    }

    /** @return array{small: string, medium: string|null, large: string|null}|null */
    public function photo(Shop $shop): ?array
    {
        return $shop->photo_file_id === null ? null : $this->photos->urls(StoredFile::query()->find($shop->photo_file_id));
    }
}
