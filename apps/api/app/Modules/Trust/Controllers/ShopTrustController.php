<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: La vendeuse répond à un problème et à un avis.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Controllers;

use App\Modules\Content\Services\TextGuard;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Shops\Services\MyShop;
use App\Modules\Trust\Models\Claim;
use App\Modules\Trust\Models\Rating;
use App\Modules\Trust\Services\Claims;
use App\Modules\Trust\Services\ClaimView;
use App\Modules\Trust\Services\Ratings;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShopTrustController
{
    public function __construct(private readonly MyShop $mine, private readonly TextGuard $guard) {}

    /**
     * Problèmes signalés par mes clients : à répondre d'abord.
     *
     * @response array{data: list<array{id: string, reference: string, type: 'not_received'|'missing'|'different'|'bad_quality'|'food_poisoning', status: 'reported'|'to_decide'|'accepted'|'refused', description: string, wish: 'partial_refund'|'full_refund'|'new_dish', wished_amount: int|null, name: string, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, photos: list<string>, shop_answer: string|null, answer_before: string, outcome: 'refund'|'new_dish'|null, refund_amount: int|null, decision_reason: string|null, created_at: string}>}
     */
    public function claims(ClaimView $view): JsonResponse
    {
        $claims = $this->mineClaims()->with(['order.items.options'])->orderByRaw("status <> 'reported'")->orderByDesc('created_at')->limit(50)->get();

        return new JsonResponse(['data' => $claims->map(static fn (Claim $claim): array => $view->line($claim))->all()]);
    }

    /**
     * D'accord avec la demande du client, ou ma version : l'équipe tranche.
     *
     * @response array{saved: true}
     */
    public function answer(Request $request, OrderSteps $steps, Claims $claims, string $id): JsonResponse
    {
        $data = $request->validate(['agrees' => 'required|boolean', 'answer' => 'nullable|required_if:agrees,false|string|min:3|max:1000']);
        $this->guard->check(['answer' => $data['answer'] ?? null]);
        // La commande d'abord, comme partout : deux actions ensemble attendent leur tour
        $order = $steps->lock($this->mineClaims()->findOrFail($id)->order_id);
        $claims->answer(Claim::query()->lockForUpdate()->findOrFail($id)->setRelation('order', $order), (bool) $data['agrees'], $data['answer'] ?? null);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Mes avis.
     *
     * @response array{average: float|null, count: int, data: list<array{id: string, score: int, name: string, comment: string|null, reply: string|null, at: string}>}
     */
    public function ratings(Ratings $ratings): JsonResponse
    {
        $id = $this->mine->get()->id;

        return new JsonResponse(['average' => $ratings->summary($id)['average'] ?? null, 'count' => $ratings->summary($id)['count'] ?? 0, 'data' => $ratings->latest($id)]);
    }

    /**
     * Répond à un avis, une fois. Elle ne peut pas le supprimer.
     *
     * @response array{saved: true}
     */
    public function reply(Request $request, string $id): JsonResponse
    {
        $reply = trim($request->validate(['reply' => 'required|string|min:2|max:500'])['reply']);
        $this->guard->check(['reply' => $reply]);
        $done = Rating::query()->where('shop_id', $this->mine->get()->id)->whereKey($id)->whereNull('shop_reply')->update(['shop_reply' => $reply]);

        return $done === 1 ? new JsonResponse(['saved' => true]) : throw new ApiException(ErrorCode::WrongStep);
    }

    /** @return Builder<Claim> problèmes de ses commandes seulement */
    private function mineClaims(): Builder
    {
        return Claim::query()->whereHas('order.sale', fn (Builder $sale) => $sale->where('shop_id', $this->mine->get()->id));
    }
}
