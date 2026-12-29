<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Fabrique les liens secrets et arrête ceux qui en cherchent au hasard.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\RateLimiter;

/** Partagé par le lien de suivi du client et le lien du livreur. */
final class SecretLinks
{
    /** Liens inconnus par adresse internet, en dix minutes. */
    private const MAX_UNKNOWN = 20;

    /** Secret calculé avec la clé du serveur : rien à garder en clair, et impossible à deviner. */
    public function token(string $kind, string $id): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', "{$kind}:{$id}", (string) config('app.key'), true)), '+/', '-_'), '=');
    }

    /** Empreinte gardée dans la base. */
    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Cherche par empreinte. Seuls les liens faux comptent : une personne qui suit sa commande n'est jamais bloquée.
     *
     * @template T of object
     *
     * @param  callable(string): (T|null)  $search
     * @return T
     *
     * @throws ApiException 404 lien inconnu, 429 trop de liens inconnus
     */
    public function find(string $token, callable $search): object
    {
        $key = 'lien-inconnu:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_UNKNOWN)) {
            throw new ApiException(ErrorCode::SlowDown);
        }
        $found = $search($this->hash($token));
        if ($found === null) {
            RateLimiter::hit($key, 600);
            throw new ApiException(ErrorCode::NotFound);
        }

        return $found;
    }
}
