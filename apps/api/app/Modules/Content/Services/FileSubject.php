<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Vérification d'une photo par l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Models\StoredFile;

final class FileSubject implements ModeratedSubject
{
    public function __construct(private readonly Photos $photos) {}

    public function type(): SubjectType
    {
        return SubjectType::File;
    }

    /** On signale un plat ou une boutique, pas une photo seule. */
    public function isPublic(string $id): bool
    {
        return false;
    }

    /** Une photo à vérifier n'est pas encore publique : rien à masquer. */
    public function hide(string $id): void {}

    public function accept(string $id): void
    {
        $file = StoredFile::query()->findOrFail($id);
        if ($file->review_state === ReviewState::Held) {
            $this->photos->publish($file);
        }
    }

    public function remove(string $id, string $reason): void
    {
        $this->photos->refuse(StoredFile::query()->findOrFail($id), $reason);
    }

    public function describe(array $ids): array
    {
        return StoredFile::query()->findMany($ids)->mapWithKeys(fn (StoredFile $file) => [$file->id => [
            'title' => 'Photo', 'text' => null,
            'photo' => $this->photos->urls($file)['medium'] ?? $this->photos->privateUrl($file, 'medium'),
        ]])->all();
    }
}
