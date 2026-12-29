<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ce qui attend l'équipe. Chaque module annonce ses propres files.
 */

declare(strict_types=1);

namespace App\Modules\Team\Contracts;

interface TodoSource
{
    /** Nom de l'étiquette posée dans le fournisseur du module. */
    public const TAG = 'todo-sources';

    /**
     * @return list<array{key: string, label: string, path: string, priority: int, roles: list<string>, count: int, oldest: string|null}>
     *                                                                                                                                    priorité 1 = le plus urgent ; oldest = date du plus ancien
     */
    public function todo(): array;
}
