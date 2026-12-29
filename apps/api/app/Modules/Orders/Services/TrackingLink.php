<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Lien secret de suivi. Il se recalcule, donc rien de lisible n'est gardé dans la base.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\RateLimiter;

final class TrackingLink
{
    /** Liens inconnus par adresse internet, en dix minutes : personne ne cherche au hasard. */
    private const MAX_UNKNOWN = 20;

    /** Secret d'une commande : impossible à deviner sans la clé du serveur. */
    public function token(string $orderId): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', 'suivi:'.$orderId, (string) config('app.key'), true)), '+/', '-_'), '=');
    }

    /** Empreinte gardée dans la base. */
    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Adresse complète, pour un message. */
    public function url(Order $order): string
    {
        return config('app.web_url').'/suivi/'.$this->token($order->id);
    }

    /**
     * Retrouve la commande d'un lien.
     *
     * @throws ApiException 404 lien inconnu, 429 trop de liens inconnus
     */
    public function find(string $token): Order
    {
        // Seuls les liens faux comptent : une personne qui suit sa commande n'est jamais bloquée
        $key = 'lien-inconnu:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_UNKNOWN)) {
            throw new ApiException(ErrorCode::SlowDown);
        }
        $order = Order::query()->where('tracking_token_hash', $this->hash($token))->first();
        if ($order === null) {
            RateLimiter::hit($key, 600);
            throw new ApiException(ErrorCode::NotFound);
        }

        return $order;
    }
}
