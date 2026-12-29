<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: « À faire » du support : intoxications, aide en retard, réclamations, plats jamais remis.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Team\Contracts\TodoSource;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class TrustTodo implements TodoSource
{
    public function todo(): array
    {
        $claims = static fn (string $sign): Builder => DB::table('claims')->where('status', 'to_decide')->where('type', $sign, 'food_poisoning');
        $help = static fn (string $sign): Builder => DB::table('help_requests')->whereNull('answered_at')->where('answer_before', $sign, now());
        $left = DB::table('orders')->join('sale_slots', 'sale_slots.id', '=', 'slot_id')->whereIn('orders.status', ['paid', 'preparing', 'on_the_way', 'ready_for_pickup'])->where('ends_at', '<', now()->subDay());

        return [
            $this->line('poisoning', 'Client malade', '/reclamations', 1, $claims('='), 'created_at'),
            $this->line('help_late', 'Demandes d’aide en retard', '/aide', 5, $help('<='), 'created_at'),
            $this->line('claims', 'Réclamations à trancher', '/reclamations', 30, $claims('<>'), 'created_at'),
            $this->line('orders_left', 'Plats payés, jamais remis', '/commandes?reste=1', 32, $left, 'ends_at'),
            $this->line('help', 'Demandes d’aide', '/aide', 60, $help('>'), 'created_at'),
        ];
    }

    /** @return array{key: string, label: string, path: string, priority: int, roles: list<string>, count: int, oldest: string|null} */
    private function line(string $key, string $label, string $path, int $priority, Builder $rows, string $date): array
    {
        $count = (clone $rows)->count();
        $oldest = $rows->min($date);

        return ['key' => $key, 'label' => $label, 'path' => $path, 'priority' => $priority, 'roles' => ['support'], 'count' => $count, 'oldest' => $oldest === null ? null : (string) $oldest];
    }
}
