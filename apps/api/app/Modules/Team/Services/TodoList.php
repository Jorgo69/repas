<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Liste « À faire » d'un membre : seulement ce que ses rôles permettent, le plus urgent en haut.
 */

declare(strict_types=1);

namespace App\Modules\Team\Services;

use App\Modules\Team\Contracts\TodoSource;
use App\Modules\Team\Models\StaffMember;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Tag;

final class TodoList
{
    /** @param  iterable<TodoSource>  $sources */
    public function __construct(#[Tag(TodoSource::TAG)] private readonly iterable $sources) {}

    /** @return list<array{key: string, label: string, path: string, count: int, oldest: string|null}> */
    public function for(StaffMember $staff): array
    {
        $roles = $staff->roles();
        $lines = [];
        foreach ($this->sources as $source) {
            foreach ($source->todo() as $line) {
                if ($line['count'] > 0 && (in_array('admin', $roles, true) || array_intersect($line['roles'], $roles) !== [])) {
                    $lines[] = $line;
                }
            }
        }
        usort($lines, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return array_map(static fn (array $line): array => [
            'key' => $line['key'], 'label' => $line['label'], 'path' => $line['path'], 'count' => $line['count'],
            'oldest' => $line['oldest'] === null ? null : CarbonImmutable::parse($line['oldest'])->toIso8601ZuluString(),
        ], $lines);
    }
}
