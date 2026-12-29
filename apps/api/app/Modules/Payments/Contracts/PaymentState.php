<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: État d'un paiement lu chez l'agrégateur, dans nos mots.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

final readonly class PaymentState
{
    /**
     * @param  'waiting'|'approved'|'expired'  $status  un refus reste « waiting »
     * @param  int  $amount  somme demandée
     * @param  int  $debited  somme prise au client
     * @param  int  $fee  part gardée par l'agrégateur
     */
    public function __construct(public string $status, public int $amount = 0, public int $debited = 0, public int $fee = 0) {}
}
