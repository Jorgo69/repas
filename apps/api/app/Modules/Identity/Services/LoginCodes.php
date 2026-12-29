<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Vérifie un code reçu : cinq essais au plus, dix minutes, une seule utilisation.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class LoginCodes
{
    private const MAX_TRIES = 5;

    /** Un peu plus que la vie d'un code. */
    private const MEMORY_SECONDS = 900;

    /**
     * Consomme un code.
     *
     * @throws ApiException code faux, trop vieux ou trop d'essais
     */
    public function consume(Contact $contact, string $code): void
    {
        $row = DB::table('login_codes')->where('contact', $contact->value)->whereNull('used_at')->where('expires_at', '>', now())->orderByDesc('created_at')->lockForUpdate()->first();
        if ($row === null || RateLimiter::tooManyAttempts('code-connexion:'.$row->id, self::MAX_TRIES)) {
            throw ApiException::field('code', 'Ce code ne marche plus. Demandez-en un nouveau.', ErrorCode::WrongCode);
        }
        // L'essai compte avant de vérifier, et hors de la base : un refus y efface tout ce que l'appel a écrit
        RateLimiter::hit('code-connexion:'.$row->id, self::MEMORY_SECONDS);
        if (! Hash::check($code, $row->code_hash)) {
            throw ApiException::field('code', 'Code incorrect.', ErrorCode::WrongCode);
        }
        DB::table('login_codes')->where('id', $row->id)->update(['used_at' => now()]);
    }
}
