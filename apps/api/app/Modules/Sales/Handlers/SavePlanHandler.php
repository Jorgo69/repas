<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Enregistre une semaine type et refait la vente qui attend. Une vente déjà ouverte ne bouge jamais.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Handlers;

use App\Modules\Sales\Commands\SavePlan;
use App\Modules\Sales\Models\WeeklyPlan;
use App\Modules\Sales\Services\Calendar;
use App\Modules\Sales\Services\PlanSales;
use App\Modules\Sales\Services\SaleBuilder;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SavePlanHandler implements CommandHandler
{
    public function __construct(private readonly SaleBuilder $builder, private readonly PlanSales $sales) {}

    /**
     * @param  SavePlan  $command
     *
     * @throws ApiException 404 semaine d'une autre, 422 plats ou dates refusés
     */
    public function handle(Command $command): WeeklyPlan
    {
        $this->builder->check($command->shop, $command->dishes, $command->values['allows_pickup'], $command->values['allows_delivery']);

        return DB::transaction(function () use ($command): WeeklyPlan {
            $plan = $command->planId === null
                ? new WeeklyPlan(['shop_id' => $command->shop->id])
                : WeeklyPlan::query()->where('shop_id', $command->shop->id)->lockForUpdate()->findOrFail($command->planId);
            $plan->fill($command->values)->save();
            DB::table('weekly_plan_dishes')->where('weekly_plan_id', $plan->id)->delete();
            DB::table('weekly_plan_dishes')->insert(array_map(static fn (array $line): array => ['weekly_plan_id' => $plan->id, 'max_per_customer' => null, ...$line], $command->dishes));
            DB::table('weekly_plan_slots')->where('weekly_plan_id', $plan->id)->delete();
            DB::table('weekly_plan_slots')->insert(array_map(static fn (array $slot): array => ['id' => (string) Str::uuid7(), 'weekly_plan_id' => $plan->id, ...$slot], $command->slots));
            // Les règles de dates se vérifient sur une vraie semaine
            $dates = Calendar::dates($plan, CarbonImmutable::now(Calendar::ZONE)->startOfWeek(CarbonImmutable::MONDAY));
            $this->builder->checkDates($dates['opens_at'], $dates['closes_at'], $dates['slots']);
            $this->sales->rebuild($plan);

            return $plan;
        });
    }
}
