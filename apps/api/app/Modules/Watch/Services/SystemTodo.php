<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Met les pannes en haut de la liste « À faire » des administrateurs.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Services;

use App\Modules\Team\Contracts\TodoSource;

final class SystemTodo implements TodoSource
{
    public function __construct(private readonly SystemWatch $watch) {}

    public function todo(): array
    {
        return [['key' => 'system', 'label' => 'Problème technique', 'path' => '/technique', 'priority' => 3, 'roles' => [], 'count' => count($this->watch->problems()), 'oldest' => null]];
    }
}
