<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Contrat d'un agrégateur. En changer ne touche que la classe branchée.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

use App\Shared\Errors\ApiException;

interface PaymentGateway
{
    /** Nom gardé sur chaque paiement. */
    public function name(): string;

    /**
     * Crée la demande de paiement et rend la page où payer.
     *
     * @param  int  $total  somme montrée au client
     * @param  int  $fee  frais de paiement compris dans ce total
     * @return array{id: string, url: string, asked: int}
     *
     * @throws ApiException 503 agrégateur injoignable
     */
    public function create(string $reference, int $total, int $fee, string $description, string $returnUrl): array;

    /**
     * Relit l'état réel. C'est la seule preuve d'un paiement.
     *
     * @throws ApiException 503 agrégateur injoignable
     */
    public function read(string $id): PaymentState;
}
