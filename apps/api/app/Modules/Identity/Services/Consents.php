<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Garde la preuve d'un accord, avec la version du texte en vigueur.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Consents
{
    public function __construct(private readonly Settings $settings) {}

    /** Note l'accord d'une personne ou d'une commande sans compte. */
    public function accept(string $document, ?string $userId, ?string $orderId = null): void
    {
        DB::table('consents')->insert([
            'id' => (string) Str::uuid7(), 'user_id' => $userId, 'order_id' => $orderId, 'document' => $document,
            'version' => $this->settings->string('terms_version'), 'accepted_at' => now(),
        ]);
    }
}
