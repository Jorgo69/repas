<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Repères proposés par des vendeuses, dans la liste « À faire ».
 */

declare(strict_types=1);

namespace App\Modules\Places\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Support\Facades\DB;

final class PlaceTodo implements TodoSource
{
    /** Les recherches des clients n'y sont pas : elles aident à compléter la liste, sans presser. */
    public function todo(): array
    {
        $row = DB::table('landmark_requests')->whereNotNull('shop_id')->where('status', 'open')->selectRaw('count(*) as count, min(created_at) as oldest')->first();

        return [['key' => 'landmark_requests', 'label' => 'Repères proposés', 'path' => '/villes', 'priority' => 90, 'roles' => ['admin'], 'count' => (int) $row?->count, 'oldest' => $row?->oldest]];
    }
}
