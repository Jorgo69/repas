<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Envoi d'une photo, suivi de son contrôle, lecture d'une image fermée.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

declare(strict_types=1);

namespace App\Modules\Content\Controllers;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Jobs\CheckPhoto;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

final class FileController
{
    public function __construct(private readonly Photos $photos) {}

    /**
     * Envoie une photo. La réponse part avant l'analyse : « state » dit où elle en est.
     *
     * @status 201
     *
     * @response array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null, preview: string|null}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['file' => 'required|file', 'purpose' => 'required|in:dish,shop,identity,proof']);
        /** @var UploadedFile $upload */
        $upload = $data['file'];
        $file = $this->photos->store($upload, FilePurpose::from($data['purpose']), (string) $request->user('user')?->getAuthIdentifier());
        if ($file->visibility === 'public') {
            CheckPhoto::dispatch($file->id);
        }

        return new JsonResponse($this->view($file), 201);
    }

    /**
     * Photo d'un plat modèle, par l'équipe : nettoyée, puis publiée sans attendre.
     *
     * @status 201
     *
     * @response array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null, preview: string|null}
     */
    public function storeForTeam(Request $request): JsonResponse
    {
        $data = $request->validate(['file' => 'required|file']);
        /** @var UploadedFile $upload */
        $upload = $data['file'];
        $file = $this->photos->store($upload, FilePurpose::Dish, null);
        $this->photos->prepareSizes($file, (string) $this->photos->source($file));
        $this->photos->publish($file);

        return new JsonResponse($this->view($file), 201);
    }

    /**
     * Preuve d'un envoi d'argent, par la finance : chiffrée, jamais publique.
     *
     * @status 201
     *
     * @response array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null, preview: string|null}
     */
    public function storeProof(Request $request): JsonResponse
    {
        $data = $request->validate(['file' => 'required|file']);
        /** @var UploadedFile $upload */
        $upload = $data['file'];

        return new JsonResponse($this->view($this->photos->store($upload, FilePurpose::Proof, null)), 201);
    }

    /**
     * Suit le contrôle d'une photo. Seul son auteur la voit.
     *
     * @response array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null, preview: string|null}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        return new JsonResponse($this->view(StoredFile::query()->where('user_id', $request->user('user')?->getAuthIdentifier())->findOrFail($id)));
    }

    /** Image fermée, ouverte par un lien signé de quelques minutes. */
    public function image(string $id, string $size): Response
    {
        $content = $this->photos->read($id, $size) ?? throw new ApiException(ErrorCode::NotFound);

        return new Response($content, 200, [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'", 'Referrer-Policy' => 'no-referrer',
        ]);
    }

    /** @return array{id: string, state: string, reason: string|null, preview: string|null} */
    private function view(StoredFile $file): array
    {
        return ['id' => $file->id, 'state' => $file->review_state->value, 'reason' => $file->refusal_reason, 'preview' => $this->photos->urls($file)['small'] ?? $this->photos->privateUrl($file)];
    }
}
