<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Faux SMS : arrive dans la boîte d'essai avec les emails, sans rien envoyer ni payer.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Services;

use Illuminate\Support\Facades\Mail;

final class LocalSmsSender implements SmsSender
{
    /** Dépose le SMS dans la boîte d'essai. */
    public function send(string $phone, string $text): void
    {
        Mail::raw($text, static fn ($message) => $message->to(ltrim($phone, '+').'@sms.test')->subject('SMS'));
    }
}
