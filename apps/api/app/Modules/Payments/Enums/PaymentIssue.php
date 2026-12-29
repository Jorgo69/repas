<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Paiement reçu mais à regarder par la finance.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Enums;

enum PaymentIssue: string
{
    /** Arrivé quand il ne restait plus de portion */
    case Late = 'late';
    /** La commande était déjà payée */
    case Double = 'double';
    /** Somme différente de celle demandée */
    case Amount = 'amount';
    /** Commande bien payée, mais le client a été débité d'une autre somme que celle affichée */
    case Fees = 'fees';
}
