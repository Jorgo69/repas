<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Semaine type de la vendeuse : la régler, la mettre en pause, sauter une semaine.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Controllers;

use App\Modules\Sales\Commands\SavePlan;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\WeeklyPlan;
use App\Modules\Sales\Services\PlanSales;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Bus\CommandBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PlanController
{
    public function __construct(private readonly MyShop $mine, private readonly CommandBus $commands, private readonly PlanSales $sales) {}

    /**
     * Mes semaines types.
     *
     * @response array{data: list<array{id: string, name: string, opens_day: int, opens_time: string, closes_day: int, closes_time: string, allows_pickup: bool, allows_delivery: bool, status: 'active'|'paused', paused_until: string|null, dishes: list<array{dish_id: string, price: int, max_quantity: int, max_per_customer: int|null}>, slots: list<array{days_after_closing: int, starts_time: string, ends_time: string}>, skips: list<string>}>}
     */
    public function index(): JsonResponse
    {
        $plans = WeeklyPlan::query()->where('shop_id', $this->mine->get()->id)->orderBy('id')->get();
        $of = static fn (string $table) => DB::table($table)->whereIn('weekly_plan_id', $plans->modelKeys());
        $dishes = $of('weekly_plan_dishes')->get()->groupBy('weekly_plan_id');
        $slots = $of('weekly_plan_slots')->orderBy('days_after_closing')->orderBy('starts_time')->get()->groupBy('weekly_plan_id');
        $skips = $of('weekly_plan_skips')->where('week_start', '>=', now()->subWeek()->toDateString())->orderBy('week_start')->get()->groupBy('weekly_plan_id');

        return new JsonResponse(['data' => $plans->map(static fn (WeeklyPlan $plan): array => [
            ...$plan->only(['id', 'name', 'opens_day', 'closes_day', 'allows_pickup', 'allows_delivery', 'status', 'paused_until']),
            'opens_time' => substr($plan->opens_time, 0, 5), 'closes_time' => substr($plan->closes_time, 0, 5),
            'dishes' => $dishes->get($plan->id, collect())->map(static fn ($line): array => ['dish_id' => $line->dish_id, 'price' => (int) $line->price, 'max_quantity' => $line->max_quantity, 'max_per_customer' => $line->max_per_customer])->values()->all(),
            'slots' => $slots->get($plan->id, collect())->map(static fn ($slot): array => ['days_after_closing' => $slot->days_after_closing, 'starts_time' => substr($slot->starts_time, 0, 5), 'ends_time' => substr($slot->ends_time, 0, 5)])->values()->all(),
            'skips' => $skips->get($plan->id, collect())->pluck('week_start')->all(),
        ])->all()]);
    }

    /**
     * Règle une semaine type. La première vente se prépare aussitôt.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function store(Request $request): JsonResponse
    {
        return new JsonResponse(['id' => $this->save($request->validate([...self::rules()]), null)->id], 201);
    }

    /**
     * Change la semaine type pour les prochaines ventes.
     *
     * @response array{id: string}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        return new JsonResponse(['id' => $this->save($request->validate([...self::rules()]), $id)->id]);
    }

    /**
     * « Pas cette semaine ».
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function skip(Request $request, string $id): JsonResponse
    {
        $week = CarbonImmutable::parse($request->validate(['week_start' => 'required|date_format:Y-m-d'])['week_start']);
        $plan = $this->plan($id);
        if (! $week->isMonday()) {
            throw ApiException::field('week_start', 'Donnez le lundi de la semaine.');
        }
        DB::transaction(function () use ($plan, $week): void {
            $sale = Sale::query()->where('weekly_plan_id', $plan->id)->where('week_start', $week->toDateString())->lockForUpdate()->first();
            if ($sale !== null && ! $sale->isUpcoming()) {
                throw new ApiException(ErrorCode::WrongStep, 'Cette vente est déjà ouverte. Mettez-la en pause ou annulez-la.');
            }
            DB::table('weekly_plan_skips')->insertOrIgnore(['weekly_plan_id' => $plan->id, 'week_start' => $week->toDateString()]);
            $sale?->delete();
            $this->sales->prepare($plan);
        });

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Reprend une semaine sautée.
     *
     * @response array{saved: true}
     */
    public function unskip(string $id, string $week): JsonResponse
    {
        $plan = $this->plan($id);
        DB::transaction(function () use ($plan, $week): void {
            DB::table('weekly_plan_skips')->where('weekly_plan_id', $plan->id)->where('week_start', $week)->delete();
            $this->sales->rebuild($plan);
        });

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Met en pause, jusqu'à une date ou sans date.
     *
     * @response array{saved: true}
     */
    public function pause(Request $request, string $id): JsonResponse
    {
        $until = $request->validate(['until' => 'nullable|date_format:Y-m-d|after:today'])['until'] ?? null;
        $plan = $this->plan($id);
        DB::transaction(function () use ($plan, $until): void {
            $plan->update(['status' => 'paused', 'paused_until' => $until]);
            $this->sales->drop($plan);
        });

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Reprend après une pause.
     *
     * @response array{saved: true}
     */
    public function resume(string $id): JsonResponse
    {
        $plan = $this->plan($id);
        $plan->update(['status' => 'active', 'paused_until' => null]);
        $this->sales->prepare($plan);

        return new JsonResponse(['saved' => true]);
    }

    /** @return array<string, string> règles d'une semaine type */
    private static function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:60', 'opens_day' => 'required|integer|between:1,7', 'opens_time' => 'required|date_format:H:i', 'closes_day' => 'required|integer|between:1,7', 'closes_time' => 'required|date_format:H:i',
            'allows_pickup' => 'required|boolean', 'allows_delivery' => 'required|boolean', ...SaleController::dishRules(),
            'slots' => 'required|array|min:1|max:14', 'slots.*.days_after_closing' => 'required|integer|between:0,6', 'slots.*.starts_time' => 'required|date_format:H:i', 'slots.*.ends_time' => 'required|date_format:H:i',
        ];
    }

    /** @param  array<string, mixed>  $data  déjà vérifiées par rules() */
    private function save(array $data, ?string $id): WeeklyPlan
    {
        /** @var array{name: string, opens_day: int, opens_time: string, closes_day: int, closes_time: string, allows_pickup: bool, allows_delivery: bool, dishes: list<array{dish_id: string, price: int, max_quantity: int, max_per_customer?: int|null}>, slots: list<array{days_after_closing: int, starts_time: string, ends_time: string}>} $data */
        $values = ['name' => $data['name'], 'opens_day' => $data['opens_day'], 'opens_time' => $data['opens_time'], 'closes_day' => $data['closes_day'], 'closes_time' => $data['closes_time'], 'allows_pickup' => $data['allows_pickup'], 'allows_delivery' => $data['allows_delivery']];

        /** @var WeeklyPlan */
        return $this->commands->dispatch(new SavePlan($this->mine->get(), $id, $values, $data['dishes'], $data['slots']));
    }

    private function plan(string $id): WeeklyPlan
    {
        return WeeklyPlan::query()->where('shop_id', $this->mine->get()->id)->findOrFail($id);
    }
}
