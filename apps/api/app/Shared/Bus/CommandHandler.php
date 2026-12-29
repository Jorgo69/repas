<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:07
 *
 * @ Description: Contrat d'une classe qui traite une commande.
 */

declare(strict_types=1);

namespace App\Shared\Bus;

interface CommandHandler
{
    /** Traite la demande et rend son résultat. */
    public function handle(Command $command): mixed;
}
