<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Contrat d'un fournisseur de SMS. En changer ne touche que la classe branchée ici.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Services;

interface SmsSender
{
    /** Envoie un texte court à un numéro international. Lève une erreur si l'envoi échoue. */
    public function send(string $phone, string $text): void;
}
