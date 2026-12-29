<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Contenus à vérifier, dans la liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class ContentTodo implements TodoSource
{
    public function todo(): array
    {
        $row = DB::table('moderation_items')->where('status', 'waiting')->selectRaw('count(*) as count, min(created_at) as oldest')->first();

        return [['key' => 'moderation', 'label' => 'Photos et textes à vérifier', 'path' => '/a-verifier', 'priority' => 70, 'roles' => ['support'], 'count' => (int) $row?->count, 'oldest' => $row?->oldest]];
    }
}
