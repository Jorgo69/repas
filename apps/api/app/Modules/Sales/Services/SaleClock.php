<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Ce que l'horloge fait chaque minute : rappeler, ouvrir, fermer et finir les ventes (décision 18).
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Events\SaleOpened;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\WeeklyPlan;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Services\ShopAccess;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SaleClock
{
    /** Ventes ouvertes de suite sans la voir, avant de mettre sa semaine en pause. */
    private const FORGOTTEN_SALES = 2;

    public function __construct(private readonly PlanSales $plans, private readonly ShopAccess $access) {}

    /** Fait tout ce qui est arrivé à son heure. Un retard se rattrape au passage suivant. */
    public function tick(): void
    {
        $this->each(WeeklyPlan::query()->where('status', 'paused')->where('paused_until', '<=', now(Calendar::ZONE)->toDateString()), function (WeeklyPlan $plan): void {
            $plan->update(['status' => 'active', 'paused_until' => null]);
            $this->plans->prepare($plan);
        });
        $this->each(Sale::query()->whereIn('status', [SaleStatus::Open, SaleStatus::Paused])->where('closes_at', '<=', now()), static fn (Sale $sale) => $sale->update(['status' => SaleStatus::Closed]));
        $this->each(Sale::query()->where('status', SaleStatus::Ready)->where('closes_at', '<=', now()), $this->missed(...));
        $this->each(Sale::query()->where('status', SaleStatus::Closed)->whereDoesntHave('slots', static fn (Builder $slot) => $slot->where('ends_at', '>', now())), static fn (Sale $sale) => $sale->update(['status' => SaleStatus::Done]));
        $this->each($this->visible()->where('opens_at', '>', now())->where('opens_at', '<=', now()->addDay())->whereNull('reminded_at'), $this->remind(...));
        $this->each($this->visible()->where('opens_at', '<=', now())->where('closes_at', '>', now()), $this->open(...));
    }

    /** Ouvre une vente prête. Appelée par l'horloge ou par la vendeuse. */
    public function open(Sale $sale): void
    {
        $plan = $sale->plan;
        if ($plan !== null && $this->isForgotten($plan, $sale->shop->user_id)) {
            $plan->update(['status' => 'paused', 'paused_until' => null]);
            $this->plans->drop($plan);
            $this->access->tell($sale->shop, 'plan_forgotten', [], $sale->id, '/ma-boutique/ventes');

            return;
        }
        // Tous ses plats ont été retirés depuis : une vente vide ne sert à personne
        if ($sale->dishes()->whereHas('dish', static fn (Builder $dish) => $dish->where('status', 'active'))->doesntExist()) {
            return;
        }
        $opened = Sale::query()->whereKey($sale->id)->where('status', SaleStatus::Ready)->update(['status' => SaleStatus::Open, 'opened_at' => now()]);
        if ($opened === 1) {
            event(new SaleOpened($sale->refresh()));
            if ($plan !== null) {
                $this->plans->prepare($plan);
            }
        }
    }

    /** L'heure limite est passée avant l'ouverture : semaine suivante, ou nouvelles dates à choisir. */
    private function missed(Sale $sale): void
    {
        if ($sale->plan === null) {
            $sale->update(['status' => SaleStatus::Draft]);

            return;
        }
        $plan = $sale->plan;
        $sale->delete();
        $this->plans->prepare($plan);
    }

    /** Rappel de la veille. Sans réponse, la vente s'ouvre. */
    private function remind(Sale $sale): void
    {
        $sale->update(['reminded_at' => now()]);
        $this->access->tell($sale->shop, 'sale_tomorrow', ['when' => Calendar::say($sale->opens_at)], $sale->id, '/ma-boutique/ventes/'.$sale->id);
    }

    /** Ses deux dernières ventes se sont ouvertes sans qu'elle vienne. */
    private function isForgotten(WeeklyPlan $plan, string $userId): bool
    {
        $opened = Sale::query()->where('weekly_plan_id', $plan->id)->whereNotNull('opened_at')->orderByDesc('opened_at')->limit(self::FORGOTTEN_SALES)->pluck('opened_at');
        $seen = DB::table('sessions')->where('owner_type', 'user')->where('owner_id', $userId)->max('last_used_at');

        return $opened->count() === self::FORGOTTEN_SALES && ($seen === null || $opened->last()?->greaterThan($seen));
    }

    /** @return Builder<Sale> ventes prêtes d'une boutique que le public peut voir */
    private function visible(): Builder
    {
        return Sale::query()->with(['shop.user', 'plan'])->where('status', SaleStatus::Ready)
            ->whereHas('shop', static fn (Builder $shop) => $shop->where('status', ShopStatus::Approved)->where('is_hidden', false));
    }

    /**
     * Traite chaque ligne à part : une panne sur l'une n'arrête pas les autres.
     *
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<T>  $rows
     * @param  Closure(T): mixed  $work
     */
    private function each(Builder $rows, Closure $work): void
    {
        foreach ($rows->limit(500)->get() as $row) {
            try {
                DB::transaction(static fn () => $work($row));
            } catch (Throwable $problem) {
                report($problem);
            }
        }
    }
}
