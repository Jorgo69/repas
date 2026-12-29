<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Le support tranche une réclamation, avec les deux versions sous les yeux.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Controllers;

use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Trust\Models\Claim;
use App\Modules\Trust\Services\Claims;
use App\Modules\Trust\Services\ClaimView;
use App\Shared\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class TeamClaimController
{
    /**
     * Réclamations : client malade d'abord, puis à trancher.
     *
     * @response array{data: list<array{id: string, reference: string, type: 'not_received'|'missing'|'different'|'bad_quality'|'food_poisoning', status: 'reported'|'to_decide'|'accepted'|'refused', description: string, wish: 'partial_refund'|'full_refund'|'new_dish', wished_amount: int|null, name: string, items: list<array{name: string, quantity: int, unit_price: int, options: list<string>}>, photos: list<string>, shop_answer: string|null, answer_before: string, outcome: 'refund'|'new_dish'|null, refund_amount: int|null, decision_reason: string|null, created_at: string, shop_id: string, shop_name: string, shop_phone: string|null, customer_phone: string, order_status: 'paid'|'preparing'|'on_the_way'|'ready_for_pickup'|'delivered'|'customer_absent'|'cancelled', delivery_proof: 'code'|'declared'|null, total: int, max_refund: int, is_released: bool, customer_history: array{orders: int, claims: int}, shop_history: array{orders: int, claims: int}}>}
     */
    public function index(ClaimView $view): JsonResponse
    {
        $claims = Claim::query()->with(['order.items.options', 'order.sale.shop.user'])->orderByRaw("CASE status WHEN 'to_decide' THEN 0 WHEN 'reported' THEN 1 ELSE 2 END")->orderByRaw("type <> 'food_poisoning'")->orderByRaw("CASE WHEN status IN ('to_decide', 'reported') THEN extract(epoch FROM created_at) ELSE -extract(epoch FROM updated_at) END")->limit(50)->get();

        return new JsonResponse(['data' => $claims->map(static fn (Claim $claim): array => $view->forTeam($claim))->all()]);
    }

    /**
     * Rend une somme, demande un autre plat, ou refuse. Toujours avec la raison.
     *
     * @response array{saved: true}
     */
    public function decide(Request $request, OrderSteps $steps, Claims $claims, Audit $audit, string $id): JsonResponse
    {
        /** @var array{decision: 'refund'|'new_dish'|'refuse', amount?: int|null, reason: string} $data */
        $data = $request->validate(['decision' => 'required|in:refund,new_dish,refuse', 'amount' => 'nullable|required_if:decision,refund|integer|min:1', 'reason' => 'required|string|min:3|max:500']);
        $order = $steps->lock(Claim::query()->findOrFail($id)->order_id);
        $claims->decide(Claim::query()->lockForUpdate()->findOrFail($id)->setRelation('order', $order), $data['decision'], isset($data['amount']) ? (int) $data['amount'] : null, trim($data['reason']), (string) Auth::guard('staff')->id());
        $audit->record('claim.decided', 'claim', $id, ['decision' => $data['decision'], 'montant' => $data['amount'] ?? null]);

        return new JsonResponse(['saved' => true]);
    }
}
