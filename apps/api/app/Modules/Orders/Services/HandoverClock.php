<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Chaque minute : libère l'argent en attente, rappelle les plats oubliés, efface les vieilles positions.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class HandoverClock
{
    public function __construct(private readonly OrderSteps $steps, private readonly Release $release, private readonly ShopAccess $shops, private readonly Settings $settings) {}

    /** Fait ce qui est arrivé à son heure. Rejouée, elle ne refait rien. */
    public function tick(): void
    {
        $this->releaseDeclared();
        $this->remindLeft();
        Order::query()->whereNotNull('latitude')->where('delivered_at', '<=', now()->subDays($this->settings->int('gps_keep_days')))->update(['latitude' => null, 'longitude' => null]);
    }

    /** Remise sans code ou client absent : l'argent se libère après le délai figé sur la commande. */
    private function releaseDeclared(): void
    {
        $due = Order::query()->whereIn('status', [OrderStatus::Delivered, OrderStatus::CustomerAbsent])->whereNull('released_at')
            ->whereRaw("delivered_at + make_interval(hours => (rules->>'auto_release_hours')::int) <= ?", [now()->toIso8601String()])->limit(500)->pluck('id');
        foreach ($due as $id) {
            DB::transaction(fn () => $this->release->release($this->steps->lock($id)));
        }
    }

    /** Une heure après la fin du créneau, des plats payés ne sont pas remis : un rappel par créneau. */
    private function remindLeft(): void
    {
        $left = Order::query()->with(['sale.shop.user', 'slot'])->whereIn('status', array_filter(OrderStatus::cases(), static fn (OrderStatus $status): bool => $status->isRunning()))
            ->whereHas('slot', static fn (Builder $slot) => $slot->whereBetween('ends_at', [now()->subDays(2), now()->subHour()]))->limit(500)->get()->groupBy('slot_id');
        foreach ($left as $slotId => $orders) {
            $first = $orders->firstOrFail();
            $this->shops->tell($first->sale->shop, 'orders_left', ['count' => $orders->count()], (string) $slotId, '/ma-boutique/ventes/'.$first->sale_id.'/commandes');
        }
    }
}
