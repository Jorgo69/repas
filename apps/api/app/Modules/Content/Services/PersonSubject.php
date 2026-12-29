<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Personne signalée parce qu'elle essaie souvent d'écrire ses coordonnées. L'équipe en prend connaissance.
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Identity\Models\User;

final class PersonSubject implements ModeratedSubject
{
    public function type(): SubjectType
    {
        return SubjectType::Person;
    }

    public function isPublic(string $id): bool
    {
        return false;
    }

    public function hide(string $id): void {}

    public function accept(string $id): void {}

    /** Fermer un compte se fait depuis sa fiche, pas d'ici. */
    public function remove(string $id, string $reason): void {}

    public function describe(array $ids): array
    {
        return User::query()->findMany($ids)->mapWithKeys(static fn (User $user) => [$user->id => ['title' => $user->name ?? 'Sans nom', 'text' => 'A essayé plusieurs fois d’écrire un contact dans un texte public.', 'photo' => null]])->all();
    }
}
