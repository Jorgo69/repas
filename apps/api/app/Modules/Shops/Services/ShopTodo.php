<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Comptes à valider, dans la liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class ShopTodo implements TodoSource
{
    public function todo(): array
    {
        $row = DB::table('shop_reviews_by_team')->join('shops', 'shops.id', '=', 'shop_id')->whereNull('result')->where('shops.status', 'to_review')
            ->selectRaw('count(*) as count, min(shop_reviews_by_team.updated_at) as oldest')->first();

        return [['key' => 'shop_reviews', 'label' => 'Comptes à valider', 'path' => '/comptes', 'priority' => 50, 'roles' => ['verification'], 'count' => (int) $row?->count, 'oldest' => $row?->oldest]];
    }
}
