<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Catégories proposées, dans la liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class CategoryTodo implements TodoSource
{
    public function todo(): array
    {
        $row = DB::table('categories')->where('status', 'proposed')->selectRaw('count(*) as count, min(created_at) as oldest')->first();

        return [['key' => 'categories', 'label' => 'Catégories proposées', 'path' => '/catalogue', 'priority' => 80, 'roles' => ['catalog'], 'count' => (int) $row?->count, 'oldest' => $row?->oldest]];
    }
}
