<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: La vendeuse annule une commande ou propose une autre date.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Content\Services\TextGuard;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\Cancellation;
use App\Modules\Orders\Services\DateChanges;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleSlot;
use App\Modules\Shops\Services\MyShop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShopChangeController
{
    public function __construct(private readonly MyShop $mine, private readonly TextGuard $guard) {}

    /**
     * Ce qu'une annulation de la vente toucherait.
     *
     * @response array{orders: int, amount: int, is_soon: bool}
     */
    public function impact(Cancellation $cancellation, string $id): JsonResponse
    {
        return new JsonResponse($cancellation->impact(['sale_id' => $this->sales()->findOrFail($id)->id]));
    }

    /**
     * Annule une commande. Le client est remboursé en entier ; les frais de paiement sont pour la vendeuse.
     *
     * @response array{saved: true}
     */
    public function cancel(Request $request, OrderSteps $steps, Cancellation $cancellation, string $id): JsonResponse
    {
        $reason = $this->clean($request->validate(['reason' => 'required|string|min:3|max:200'])['reason']);
        $mine = Order::query()->whereIn('sale_id', $this->sales()->select('id'))->findOrFail($id);
        $cancellation->cancel($steps->lock($mine->id), RefundCause::ShopCancel, 'shop', $this->mine->userId(), $reason);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Propose une autre date pour un jour de vente. Chaque client répond.
     *
     * @status 201
     *
     * @response array{asked: int}
     */
    public function move(Request $request, DateChanges $changes, string $id): JsonResponse
    {
        $data = $request->validate(['slot_id' => 'required|uuid', 'starts_at' => 'required|date', 'ends_at' => 'required|date', 'reason' => 'required|string|min:3|max:200']);
        $reason = $this->clean($data['reason']);
        $sale = $this->sales()->with('shop.user')->lockForUpdate()->findOrFail($id);
        $slot = SaleSlot::query()->where('sale_id', $sale->id)->whereKey($data['slot_id'])->lockForUpdate()->firstOrFail();

        return new JsonResponse(['asked' => $changes->propose($sale, $slot, CarbonImmutable::parse($data['starts_at'])->utc(), CarbonImmutable::parse($data['ends_at'])->utc(), $reason)], 201);
    }

    /** Raison lue par les clients : ni numéro, ni mot interdit. */
    private function clean(string $reason): string
    {
        $this->guard->check(['reason' => $reason]);

        return trim($reason);
    }

    /** @return Builder<Sale> ses ventes, et seulement les siennes */
    private function sales(): Builder
    {
        return Sale::query()->where('shop_id', $this->mine->get()->id);
    }
}
