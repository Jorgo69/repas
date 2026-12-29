<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Lien secret de suivi. Il se recalcule, donc rien de lisible n'est gardé dans la base.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:28
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Shared\Errors\ApiException;

final class TrackingLink
{
    public function __construct(private readonly SecretLinks $secrets) {}

    /** Secret d'une commande : impossible à deviner sans la clé du serveur. */
    public function token(string $orderId): string
    {
        return $this->secrets->token('suivi', $orderId);
    }

    /** Empreinte gardée dans la base. */
    public function hash(string $token): string
    {
        return $this->secrets->hash($token);
    }

    /** Adresse complète, pour un message. */
    public function url(Order $order): string
    {
        return config('app.web_url').'/suivi/'.$this->token($order->id);
    }

    /** @throws ApiException 404 lien inconnu, 429 trop de liens inconnus */
    public function find(string $token): Order
    {
        return $this->secrets->find($token, static fn (string $hash) => Order::query()->where('tracking_token_hash', $hash)->first());
    }
}
