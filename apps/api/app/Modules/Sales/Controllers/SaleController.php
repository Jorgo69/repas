<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Ventes de la vendeuse.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Sales\Controllers;

use App\Modules\Catalog\Models\Option;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Orders\Services\Cancellation;
use App\Modules\Sales\Commands\SaveSale;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\PlanSales;
use App\Modules\Sales\Services\SaleClock;
use App\Modules\Sales\Services\SaleView;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Bus\CommandBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SaleController
{
    public function __construct(private readonly MyShop $mine, private readonly CommandBus $commands, private readonly SaleView $view) {}

    /** @return array<string, string> plats d'une vente ou d'une semaine type */
    public static function dishRules(): array
    {
        return ['dishes' => 'required|array|min:1|max:30', 'dishes.*.dish_id' => 'required|uuid|distinct', 'dishes.*.price' => 'required|integer|between:50,500000', 'dishes.*.max_quantity' => 'required|integer|between:1,2000', 'dishes.*.max_per_customer' => 'nullable|integer|between:1,100'];
    }

    /**
     * Mes ventes : en cours et à venir d'abord.
     *
     * @response array{data: list<array{id: string, slug: string, status: 'draft'|'ready'|'open'|'paused'|'closed'|'done'|'cancelled', opens_at: string, closes_at: string, allows_pickup: bool, allows_delivery: bool, cancel_reason: string|null, is_custom: bool, plan: array{id: string, name: string}|null, week_start: string|null, slots: list<array{id: string, starts_at: string, ends_at: string, is_closed: bool}>, dishes: list<array{id: string, dish_id: string, name: string, photo: array{small: string, medium: string|null, large: string|null}|null, price: int, max_quantity: int, max_per_customer: int|null, taken_quantity: int, option_groups: list<array{id: string, name: string, min_choices: int, max_choices: int, options: list<array{id: string, name: string, extra_price: int}>}>}>, sold_out_options: list<string>}>}
     */
    public function index(): JsonResponse
    {
        $sales = Sale::query()->with(['slots', 'dishes.dish', 'plan'])->where('shop_id', $this->mine->get()->id)
            ->orderByRaw("status IN ('done', 'cancelled')")->orderByRaw("CASE WHEN status IN ('done', 'cancelled') THEN -extract(epoch FROM closes_at) ELSE extract(epoch FROM opens_at) END")->limit(30)->get();

        return new JsonResponse(['data' => $sales->map(fn (Sale $sale): array => $this->view->mine($sale))->all()]);
    }

    /**
     * Crée une vente unique.
     *
     * @status 201
     *
     * @response array{id: string, slug: string}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'opens_at' => 'nullable|date', 'closes_at' => 'required|date', 'allows_pickup' => 'required|boolean', 'allows_delivery' => 'required|boolean', ...self::dishRules(),
            'slots' => 'required|array|min:1|max:14', 'slots.*.starts_at' => 'required|date', 'slots.*.ends_at' => 'required|date',
        ]);
        $sale = $this->save(null, $data);

        return new JsonResponse(['id' => $sale->id, 'slug' => $sale->slug], 201);
    }

    /**
     * Change une vente, seulement celle-ci. Déjà ouverte : envoyer « dishes » seul.
     *
     * @response array{id: string, slug: string}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'opens_at' => 'nullable|date', 'closes_at' => 'date|required_with:slots,opens_at', 'allows_pickup' => 'boolean|required_with:closes_at', 'allows_delivery' => 'boolean|required_with:closes_at', ...self::dishRules(),
            'slots' => 'array|min:1|max:14|required_with:closes_at', 'slots.*.starts_at' => 'required|date', 'slots.*.ends_at' => 'required|date',
        ]);
        $sale = $this->save($id, $data);

        return new JsonResponse(['id' => $sale->id, 'slug' => $sale->slug]);
    }

    /**
     * Ouvre maintenant, ou reprend après une pause.
     *
     * @response array{saved: true}
     */
    public function open(SaleClock $clock, string $id): JsonResponse
    {
        DB::transaction(function () use ($clock, $id): void {
            $sale = $this->sale($id);
            if (! $sale->shop->isPublic()) {
                throw new ApiException(ErrorCode::WrongStep, 'Votre compte n’est pas encore validé. La vente s’ouvrira après.');
            }
            if ($sale->closes_at->isPast() || ! in_array($sale->status, [SaleStatus::Ready, SaleStatus::Paused], true)) {
                throw new ApiException(ErrorCode::WrongStep);
            }
            if ($sale->status === SaleStatus::Paused) {
                $sale->update(['status' => SaleStatus::Open]);

                return;
            }
            if ($sale->opens_at->isFuture()) {
                $sale->update(['opens_at' => now()]);
            }
            $clock->open($sale);
        });

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Arrête de prendre des commandes. Celles reçues restent à livrer.
     *
     * @response array{saved: true}
     */
    public function pause(string $id): JsonResponse
    {
        DB::transaction(function () use ($id): void {
            $sale = $this->sale($id);
            if ($sale->status !== SaleStatus::Open) {
                throw new ApiException(ErrorCode::WrongStep);
            }
            $sale->update(['status' => SaleStatus::Paused]);
        });

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Annule la vente, avec la raison dite aux clients.
     *
     * @response array{saved: true}
     */
    public function cancel(Request $request, PlanSales $plans, Cancellation $cancellation, TextGuard $guard, string $id): JsonResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:3|max:200'])['reason'];
        $guard->check(['reason' => $reason]);
        DB::transaction(function () use ($id, $reason, $plans, $cancellation): void {
            $sale = $this->sale($id);
            if (in_array($sale->status, [SaleStatus::Done, SaleStatus::Cancelled], true)) {
                throw new ApiException(ErrorCode::WrongStep);
            }
            $sale->update(['status' => SaleStatus::Cancelled, 'cancel_reason' => $reason]);
            $cancellation->wholeSale($sale, $reason, $this->mine->userId());
            if ($sale->plan !== null) {
                $plans->prepare($sale->plan);
            }
        });

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Options épuisées de cette vente.
     *
     * @response array{saved: true}
     */
    public function soldOut(Request $request, string $id): JsonResponse
    {
        $ids = $request->validate(['option_ids' => 'present|array|max:100', 'option_ids.*' => 'uuid|distinct'])['option_ids'];
        DB::transaction(function () use ($id, $ids): void {
            $sale = $this->sale($id);
            // Seulement les options de ses propres plats
            $own = Option::query()->whereIn('options.id', $ids)->join('option_groups', 'option_groups.id', '=', 'option_group_id')->whereIn('dish_id', $sale->dishes()->pluck('dish_id'))->pluck('options.id');
            DB::table('sale_sold_out_options')->where('sale_id', $sale->id)->delete();
            DB::table('sale_sold_out_options')->insert($own->map(static fn (string $option): array => ['sale_id' => $sale->id, 'option_id' => $option])->all());
        });

        return new JsonResponse(['saved' => true]);
    }

    /** @param  array<string, mixed>  $data */
    private function save(?string $id, array $data): Sale
    {
        $slots = array_values(array_map(static fn (array $slot): array => ['starts_at' => CarbonImmutable::parse($slot['starts_at'])->utc(), 'ends_at' => CarbonImmutable::parse($slot['ends_at'])->utc()], $data['slots'] ?? []));
        $values = isset($data['closes_at']) ? [
            'opens_at' => isset($data['opens_at']) ? CarbonImmutable::parse($data['opens_at'])->utc() : CarbonImmutable::now(), 'closes_at' => CarbonImmutable::parse($data['closes_at'])->utc(),
            'allows_pickup' => (bool) $data['allows_pickup'], 'allows_delivery' => (bool) $data['allows_delivery'],
        ] : null;

        /** @var Sale */
        return $this->commands->dispatch(new SaveSale($this->mine->get(), $id, $values, $data['dishes'], $slots));
    }

    /** Sa vente, verrouillée le temps de l'action. */
    private function sale(string $id): Sale
    {
        return Sale::query()->where('shop_id', $this->mine->get()->id)->lockForUpdate()->findOrFail($id);
    }
}
