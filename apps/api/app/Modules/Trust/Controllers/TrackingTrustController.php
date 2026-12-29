<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Le client signale un problème, avec photos, ou donne son avis, depuis son lien.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Controllers;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Services\Photos;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Trust\Enums\ClaimType;
use App\Modules\Trust\Services\Claims;
use App\Modules\Trust\Services\Ratings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class TrackingTrustController
{
    public function __construct(private readonly TrackingLink $links, private readonly OrderSteps $steps) {}

    /**
     * Photo d'un problème : chiffrée, vue par la vendeuse et l'équipe.
     *
     * @status 201
     *
     * @response array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null, preview: string|null}
     */
    public function photo(Request $request, Photos $photos, string $token): JsonResponse
    {
        $data = $request->validate(['file' => 'required|file']);
        $order = $this->links->find($token);
        /** @var UploadedFile $upload */
        $upload = $data['file'];
        $file = $photos->store($upload, FilePurpose::Claim, null);
        $file->update(['order_id' => $order->id]);

        return new JsonResponse(['id' => $file->id, 'state' => 'published', 'reason' => null, 'preview' => $photos->privateUrl($file)], 201);
    }

    /**
     * Signale un problème.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function claim(Request $request, Claims $claims, string $token): JsonResponse
    {
        /** @var array{type: string, description: string, wish: 'partial_refund'|'full_refund'|'new_dish', amount?: int|null, file_ids?: list<string>|null} $data */
        $data = $request->validate(['type' => ['required', Rule::enum(ClaimType::class)], 'description' => 'required|string|min:5|max:1000', 'wish' => 'required|in:partial_refund,full_refund,new_dish', 'amount' => 'nullable|integer|min:1', 'file_ids' => 'nullable|array|max:3', 'file_ids.*' => 'uuid']);

        return new JsonResponse(['id' => $claims->report($this->steps->lock($this->links->find($token)->id), $data)->id], 201);
    }

    /**
     * Donne son avis sur une commande livrée.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function rate(Request $request, Ratings $ratings, string $token): JsonResponse
    {
        $data = $request->validate(['score' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:500']);
        $ratings->give($this->steps->lock($this->links->find($token)->id), (int) $data['score'], $data['comment'] ?? null);

        return new JsonResponse(['saved' => true], 201);
    }
}
