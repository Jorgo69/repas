<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Ouvre, retrouve et ferme les sessions, pour les personnes et pour l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Sessions
{
    /** Durée d'une session en jours : longue pour une vendeuse, courte pour l'équipe. */
    public const DAYS = ['user' => 60, 'staff' => 1];

    /**
     * Ouvre une session.
     *
     * @param  'user'|'staff'  $type
     * @return string jeton secret, montré une seule fois
     */
    public function open(string $type, string $ownerId): string
    {
        $token = Str::random(64);
        DB::table('sessions')->insert([
            'id' => (string) Str::uuid7(), 'owner_type' => $type, 'owner_id' => $ownerId, 'device_id' => Context::get('device_id'),
            'token_hash' => hash('sha256', $token), 'last_used_at' => now(), 'expires_at' => now()->addDays(self::DAYS[$type]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $token;
    }

    /**
     * Retrouve la personne d'un jeton encore valable.
     *
     * @param  'user'|'staff'  $type
     */
    public function owner(string $type, ?string $token): ?string
    {
        if (! $token) {
            return null;
        }
        $session = DB::table('sessions')->where('token_hash', hash('sha256', $token))->where('owner_type', $type)->where('expires_at', '>', now())->first(['id', 'owner_id', 'last_used_at']);
        // Une session utilisée se prolonge, au plus une écriture par heure
        if ($session !== null && now()->subHour()->greaterThan($session->last_used_at)) {
            DB::table('sessions')->where('id', $session->id)->update(['last_used_at' => now(), 'expires_at' => now()->addDays(self::DAYS[$type]), 'updated_at' => now()]);
        }

        return $session?->owner_id;
    }

    /** Ferme la session d'un jeton. */
    public function close(?string $token): void
    {
        DB::table('sessions')->where('token_hash', hash('sha256', (string) $token))->delete();
    }

    /** @param  'user'|'staff'  $type  Ferme toutes les sessions d'une personne : compte désactivé. */
    public function closeAll(string $type, string $ownerId): void
    {
        DB::table('sessions')->where('owner_type', $type)->where('owner_id', $ownerId)->delete();
    }
}
