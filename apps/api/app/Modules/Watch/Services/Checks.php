<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Retient quand chaque contrôle a réussi ou échoué pour la dernière fois.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Checks
{
    /** Note un résultat. */
    public function record(string $name, bool $isOk, ?string $detail = null): void
    {
        $values = [$isOk ? 'ok_at' : 'failed_at' => now(), 'detail' => $detail === null ? null : Str::limit($detail, 290), 'updated_at' => now()];
        DB::table('system_checks')->upsert(['name' => $name, 'created_at' => now(), ...$values], ['name'], array_keys($values));
    }

    /** @return array{ok_at: CarbonImmutable|null, failed_at: CarbonImmutable|null, detail: string|null} */
    public function last(string $name): array
    {
        $row = DB::table('system_checks')->where('name', $name)->first();
        $date = static fn (?string $at): ?CarbonImmutable => $at === null ? null : CarbonImmutable::parse($at);

        return ['ok_at' => $date($row?->ok_at), 'failed_at' => $date($row?->failed_at), 'detail' => $row?->detail];
    }
}
