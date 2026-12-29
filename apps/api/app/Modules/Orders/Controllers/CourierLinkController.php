<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: La vendeuse confie des commandes à un livreur, ou coupe son lien.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Identity\Services\Contact;
use App\Modules\Orders\Models\CourierLink;
use App\Modules\Orders\Services\CourierLinks;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Errors\ApiException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CourierLinkController
{
    public function __construct(private readonly MyShop $mine, private readonly CourierLinks $links) {}

    /**
     * Crée un lien pour un livreur, ou pour elle-même.
     *
     * @status 201
     *
     * @response array{id: string, url: string}
     */
    public function store(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['courier_name' => 'required|string|min:2|max:80', 'courier_phone' => 'nullable|string|max:30', 'order_ids' => 'required|array|min:1|max:200', 'order_ids.*' => 'required|uuid|distinct']);
        $sale = Sale::query()->where('shop_id', $this->mine->get()->id)->findOrFail($id);
        $phone = ($data['courier_phone'] ?? null) ? Contact::parse($data['courier_phone'], 'courier_phone') : null;
        if ($phone?->isEmail) {
            throw ApiException::field('courier_phone', 'Donnez un numéro de téléphone.');
        }
        $link = $this->links->create($sale, $data['courier_name'], $phone?->value, array_values($data['order_ids']));

        return new JsonResponse(['id' => $link->id, 'url' => $this->links->url($link)], 201);
    }

    /**
     * Coupe le lien tout de suite.
     *
     * @response array{saved: true}
     */
    public function destroy(string $id): JsonResponse
    {
        $shop = $this->mine->get()->id;
        $this->links->revoke(CourierLink::query()->whereHas('sale', static fn (Builder $sale) => $sale->where('shop_id', $shop))->lockForUpdate()->findOrFail($id));

        return new JsonResponse(['saved' => true]);
    }
}
