<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Vérifie un code reçu : cinq essais au plus, dix minutes, une seule utilisation.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class LoginCodes
{
    /**
     * Consomme un code.
     *
     * @throws ApiException code faux, trop vieux ou trop d'essais
     */
    public function consume(Contact $contact, string $code): void
    {
        $row = DB::table('login_codes')->where('contact', $contact->value)->whereNull('used_at')->where('expires_at', '>', now())->orderByDesc('created_at')->lockForUpdate()->first();
        if ($row === null || $row->attempts >= 5) {
            throw ApiException::field('code', 'Ce code ne marche plus. Demandez-en un nouveau.', ErrorCode::WrongCode);
        }
        // L'essai compte avant de vérifier : on ne peut pas deviner en lançant beaucoup d'appels
        DB::table('login_codes')->where('id', $row->id)->update(['attempts' => $row->attempts + 1, 'updated_at' => now()]);
        if (! Hash::check($code, $row->code_hash)) {
            throw ApiException::field('code', 'Code incorrect.', ErrorCode::WrongCode);
        }
        DB::table('login_codes')->where('id', $row->id)->update(['used_at' => now()]);
    }
}
