<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Fait passer une commande d'une étape à l'autre, et l'écrit dans son historique.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OrderSteps
{
    /**
     * Change l'étape. La commande doit déjà être verrouillée par l'appelant.
     *
     * @param  'customer'|'shop'|'courier'|'staff'|'system'  $actor
     * @param  array<string, mixed>  $values  autres colonnes à écrire en même temps
     * @param  array<string, mixed>|null  $changes  avant et après, pour l'historique
     */
    public function move(Order $order, OrderStatus $to, string $actor, ?string $actorId = null, ?string $reason = null, array $values = [], ?array $changes = null): void
    {
        $from = $order->exists ? $order->status : null;
        $order->fill([...$values, 'status' => $to])->save();
        DB::table('order_events')->insert([
            'id' => (string) Str::uuid7(), 'order_id' => $order->id, 'from_status' => $from?->value, 'to_status' => $to->value, 'actor_type' => $actor, 'actor_id' => $actorId,
            'device_id' => Context::get('device_id'), 'request_id' => Context::get('request_id') ?? (string) Str::uuid7(), 'reason' => $reason, 'changes' => $changes === null ? null : json_encode($changes), 'created_at' => now(),
        ]);
    }

    /** Relit une commande en la verrouillant jusqu'à la fin de la transaction. */
    public function lock(string $id): Order
    {
        return Order::query()->with(['items', 'sale.shop'])->lockForUpdate()->findOrFail($id);
    }
}
