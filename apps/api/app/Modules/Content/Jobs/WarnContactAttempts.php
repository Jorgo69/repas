<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Prévient l'équipe qu'une personne essaie souvent d'écrire ses coordonnées.
 */

declare(strict_types=1);

namespace App\Modules\Content\Jobs;

use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class WarnContactAttempts implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(private readonly string $userId) {}

    /** Ajoute la personne à la file de vérification. */
    public function handle(Moderation $moderation): void
    {
        $moderation->flag(SubjectType::Person, $this->userId, [Signal::ContactAttempts]);
    }
}
