<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Tient la prochaine vente d'une semaine type toujours prête, une seule à la fois.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\WeeklyPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class PlanSales
{
    public function __construct(private readonly SaleBuilder $builder) {}

    /** Crée la prochaine vente si aucune n'attend. */
    public function prepare(WeeklyPlan $plan): void
    {
        DB::transaction(function () use ($plan): void {
            $plan = WeeklyPlan::query()->lockForUpdate()->findOrFail($plan->id);
            if ($plan->status !== 'active' || $this->waiting($plan)->exists()) {
                return;
            }
            $next = Calendar::next($plan);
            if ($next === null) {
                return;
            }
            $lines = array_values(DB::table('weekly_plan_dishes')->join('dishes', 'dishes.id', '=', 'dish_id')->where('weekly_plan_id', $plan->id)->where('dishes.status', 'active')
                ->orderBy('dishes.id')->get(['dish_id', 'weekly_plan_dishes.price', 'max_quantity', 'max_per_customer'])
                ->map(static fn ($row): array => ['dish_id' => (string) $row->dish_id, 'price' => (int) $row->price, 'max_quantity' => (int) $row->max_quantity, 'max_per_customer' => $row->max_per_customer === null ? null : (int) $row->max_per_customer])->all());
            // Tous ses plats sont retirés : rien à vendre
            if ($lines === []) {
                return;
            }
            $sale = Sale::query()->create([
                'shop_id' => $plan->shop_id, 'slug' => $this->builder->slug($plan->shop), 'opens_at' => $next['dates']['opens_at'], 'closes_at' => $next['dates']['closes_at'],
                'allows_pickup' => $plan->allows_pickup, 'allows_delivery' => $plan->allows_delivery, 'status' => SaleStatus::Ready, 'weekly_plan_id' => $plan->id, 'week_start' => $next['week'],
                // Réglée aujourd'hui pour demain : le rappel de la veille ne dirait rien de neuf
                'reminded_at' => $next['dates']['opens_at']->lessThan(now()->addDay()) ? now() : null,
            ]);
            $this->builder->writeDishes($sale, $lines);
            $this->builder->writeSlots($sale, $next['dates']['slots']);
        });
    }

    /** Refait la vente qui attend, sauf si elle a été changée « seulement cette semaine ». */
    public function rebuild(WeeklyPlan $plan): void
    {
        $this->waiting($plan)->where('is_custom', false)->delete();
        $this->prepare($plan);
    }

    /** Enlève la vente qui attend : pause ou semaine sautée. */
    public function drop(WeeklyPlan $plan): void
    {
        $this->waiting($plan)->delete();
    }

    /** @return Builder<Sale> */
    private function waiting(WeeklyPlan $plan): Builder
    {
        return Sale::query()->where('weekly_plan_id', $plan->id)->whereIn('status', [SaleStatus::Draft, SaleStatus::Ready]);
    }
}
