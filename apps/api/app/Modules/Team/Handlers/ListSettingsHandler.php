<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Rassemble les réglages, du plus ancien changement au plus récent.
 */

declare(strict_types=1);

namespace App\Modules\Team\Handlers;

use App\Shared\Bus\Query;
use App\Shared\Bus\QueryHandler;
use App\Shared\Settings\SettingCatalog;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable as Carbon;
use Illuminate\Support\Facades\DB;

final class ListSettingsHandler implements QueryHandler
{
    public function __construct(private readonly Settings $settings) {}

    /** @return list<array<string, mixed>> */
    public function handle(Query $query): array
    {
        $history = DB::table('setting_versions')->leftJoin('staff_members', 'staff_members.id', '=', 'staff_id')
            ->orderByDesc('applies_from')->get(['key', 'value', 'applies_from', 'reason', 'staff_members.name as by'])->groupBy('key');
        $list = [];
        foreach (SettingCatalog::all() as $key => $setting) {
            $list[] = [
                'key' => $key, 'group' => $setting['group'], 'label' => $setting['label'], 'unit' => $setting['unit'],
                'type' => is_int($setting['default']) ? 'number' : 'text', 'default' => (string) $setting['default'],
                'value' => $this->settings->string($key),
                'history' => $history->get($key, collect())->map(static fn ($row): array => [
                    'value' => (string) json_decode((string) $row->value), 'from' => Carbon::parse($row->applies_from)->toIso8601ZuluString(), 'reason' => $row->reason, 'by' => $row->by,
                ])->values()->all(),
            ];
        }

        return $list;
    }
}
