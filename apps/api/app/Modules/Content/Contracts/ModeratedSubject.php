<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Ce qu'un contenu doit savoir faire pour être vérifié par l'équipe. Chaque module l'écrit pour ses propres contenus.
 */

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Enums\SubjectType;

interface ModeratedSubject
{
    /** Nom de l'étiquette posée dans le fournisseur du module. */
    public const TAG = 'moderated-subjects';

    public function type(): SubjectType;

    /** Dit si le public peut voir ce contenu, donc le signaler. */
    public function isPublic(string $id): bool;

    /** Masque en attendant l'équipe. */
    public function hide(string $id): void;

    /** L'équipe accepte : le contenu est visible. */
    public function accept(string $id): void;

    /** L'équipe retire : l'auteur reçoit la raison. */
    public function remove(string $id, string $reason): void;

    /**
     * Ce que l'équipe voit pour décider.
     *
     * @param  list<string>  $ids
     * @return array<string, array{title: string, text: string|null, photo: string|null}> par identifiant
     */
    public function describe(array $ids): array;
}
