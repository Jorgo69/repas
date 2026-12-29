<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Rassemble les contenus en attente avec ce qu'il faut pour décider.
 */

declare(strict_types=1);

namespace App\Modules\Content\Handlers;

use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use App\Shared\Bus\Query;
use App\Shared\Bus\QueryHandler;
use Carbon\CarbonImmutable as Carbon;
use Illuminate\Support\Facades\DB;

final class ListModerationHandler implements QueryHandler
{
    public function __construct(private readonly Moderation $moderation) {}

    /**
     * @return array{total: int, data: list<array<string, mixed>>}
     */
    public function handle(Query $query): array
    {
        $waiting = DB::table('moderation_items')->where('status', 'waiting');
        $total = (clone $waiting)->count();
        $items = $waiting->orderByDesc('score')->orderBy('created_at')->limit(20)->get();
        // Une lecture par type de contenu, pas une par ligne
        $seen = $items->groupBy('subject_type')->map(fn ($group, $type) => $this->moderation->subject(SubjectType::from((string) $type))->describe(array_values($group->pluck('subject_id')->map(static fn (mixed $id): string => is_string($id) ? $id : '')->all())));
        $reports = DB::table('content_reports')->whereIn('subject_id', $items->pluck('subject_id'))->orderByDesc('id')->get()->groupBy('subject_id');

        $data = $items->map(static fn ($item): array => [
            'id' => $item->id, 'type' => $item->subject_type, 'subject_id' => $item->subject_id, 'signals' => json_decode((string) $item->signals, true),
            'at' => Carbon::parse($item->created_at)->toIso8601ZuluString(),
            ...($seen[$item->subject_type][$item->subject_id] ?? ['title' => 'Contenu supprimé', 'text' => null, 'photo' => null]),
            'reports' => ($reports[$item->subject_id] ?? collect())->take(5)->map(static fn ($report): array => ['reason' => $report->reason, 'comment' => $report->comment])->values()->all(),
        ])->all();

        return ['total' => $total, 'data' => array_values($data)];
    }
}
