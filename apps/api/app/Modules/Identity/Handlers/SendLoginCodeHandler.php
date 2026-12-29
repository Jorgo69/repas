<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Crée un code à six chiffres et l'envoie par email ou SMS.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Handlers;

use App\Modules\Identity\Commands\SendLoginCode;
use App\Modules\Identity\Services\Contact;
use App\Modules\Messages\Services\Messenger;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class SendLoginCodeHandler implements CommandHandler
{
    public function __construct(private readonly Messenger $messenger) {}

    /**
     * Ne dit jamais si le contact a déjà un compte.
     *
     * @param  SendLoginCode  $command
     */
    public function handle(Command $command): null
    {
        $contact = Contact::parse($command->contact);
        // Un nouveau code remplace les précédents
        DB::table('login_codes')->where('contact', $contact->value)->whereNull('used_at')->update(['used_at' => now(), 'updated_at' => now()]);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $id = (string) Str::uuid7();
        DB::table('login_codes')->insert([
            'id' => $id, 'device_id' => $command->deviceId, 'contact' => $contact->value, 'code_hash' => Hash::make($code),
            'purpose' => 'login', 'expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->messenger->send($contact->value, 'login_code', ['code' => $code], $id);

        return null;
    }
}
