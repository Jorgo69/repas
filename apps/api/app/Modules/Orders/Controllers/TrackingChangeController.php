<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Le client annule, modifie ou répond à une nouvelle date, depuis son lien.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Services\Cancellation;
use App\Modules\Orders\Services\DateChanges;
use App\Modules\Orders\Services\OrderChange;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\TrackingLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TrackingChangeController
{
    public function __construct(private readonly TrackingLink $links, private readonly OrderSteps $steps) {}

    /**
     * Annule à temps. L'équipe rend l'argent, sauf les frais de paiement.
     *
     * @response array{saved: true}
     */
    public function cancel(Cancellation $cancellation, string $token): JsonResponse
    {
        $cancellation->byCustomer($this->steps->lock($this->links->find($token)->id));

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Change le lieu, le jour ou les choix, au même prix.
     *
     * @response array{saved: true}
     */
    public function update(Request $request, OrderChange $change, string $token): JsonResponse
    {
        /** @var array{slot_id?: string|null, place?: array{description?: string|null, landmark_id?: string|null, latitude?: float|null, longitude?: float|null}|null, items?: list<array{id: string, option_ids?: list<string>}>|null} $data */
        $data = $request->validate([
            'slot_id' => 'nullable|uuid', 'place' => 'nullable|array', 'place.description' => 'required_with:place|string|min:3|max:300', 'place.landmark_id' => 'nullable|uuid',
            'place.latitude' => 'nullable|required_with:place.longitude|numeric|between:6,13', 'place.longitude' => 'nullable|required_with:place.latitude|numeric|between:0.5,4',
            'items' => 'nullable|array|max:30', 'items.*.id' => 'required|uuid|distinct', 'items.*.option_ids' => 'array|max:60', 'items.*.option_ids.*' => 'uuid',
        ]);
        $change->change($this->steps->lock($this->links->find($token)->id), $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Accepte la nouvelle date, ou la refuse et récupère tout son argent.
     *
     * @response array{saved: true}
     */
    public function dateAnswer(Request $request, DateChanges $changes, string $token): JsonResponse
    {
        $data = $request->validate(['accepts' => 'required|boolean']);
        $changes->answer($this->steps->lock($this->links->find($token)->id), (bool) $data['accepts']);

        return new JsonResponse(['saved' => true]);
    }
}
