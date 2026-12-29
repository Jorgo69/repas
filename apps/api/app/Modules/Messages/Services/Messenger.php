<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Envoie un message par email ou SMS, en arrière-plan et une seule fois.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Services;

use App\Modules\Messages\Enums\Channel;
use App\Modules\Messages\Jobs\DeliverMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Les textes sont dans lang/fr/messages.php : sujet, phrase, et parfois un bouton. */
final class Messenger
{
    /**
     * Prépare un message. Le même message, avec la même clé, ne part jamais deux fois.
     *
     * @param  string  $contact  email, ou numéro international pour un SMS
     * @param  array<string, string|int>  $data  valeurs du texte ; « url » ajoute un bouton
     */
    public function send(string $contact, string $template, array $data, string $uniqueKey): void
    {
        $channel = str_contains($contact, '@') ? Channel::Email : Channel::Sms;
        $id = (string) Str::uuid7();
        $new = DB::table('messages_sent')->insertOrIgnore([
            'id' => $id, 'channel' => $channel->value, 'recipient' => $contact, 'template' => $template,
            'status' => 'waiting', 'unique_key' => $template.':'.$uniqueKey, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($new === 1) {
            // Part seulement si l'action qui le demande est bien enregistrée
            DeliverMessage::dispatch($id, $data)->afterCommit();
        }
    }

    /**
     * Joint une personne par le meilleur moyen connu : email gratuit d'abord, SMS sinon.
     *
     * @param  array<string, string|int>  $data
     */
    public function reach(?string $email, ?string $phone, string $template, array $data, string $uniqueKey): void
    {
        $contact = $email ?: $phone;
        if ($contact) {
            $this->send($contact, $template, $data, $uniqueKey);
        }
    }
}
