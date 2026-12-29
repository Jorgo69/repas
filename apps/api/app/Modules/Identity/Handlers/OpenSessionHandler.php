<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Vérifie le code, trouve ou crée la personne, puis ouvre sa session.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Handlers;

use App\Modules\Identity\Commands\OpenSession;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\Contact;
use App\Modules\Identity\Services\LoginCodes;
use App\Modules\Identity\Services\Sessions;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class OpenSessionHandler implements CommandHandler
{
    public function __construct(private readonly LoginCodes $codes, private readonly Sessions $sessions) {}

    /**
     * @param  OpenSession  $command
     * @return array{token: string, user: User}
     */
    public function handle(Command $command): array
    {
        $contact = Contact::parse($command->contact);
        $this->codes->consume($contact, $command->code);
        $column = $contact->isEmail ? 'email' : 'phone';
        $user = User::query()->firstOrCreate([$column => $contact->value], ['status' => 'active']);
        if ($user->status === 'closed') {
            throw new ApiException(ErrorCode::SessionExpired, 'Ce compte est fermé. Écrivez-nous depuis « Besoin d’aide ».');
        }
        $user->update([$column.'_verified_at' => now()]);
        DB::table('devices')->where('id', $command->deviceId)->update(['user_id' => $user->id]);

        return ['token' => $this->sessions->open('user', $user->id), 'user' => $user];
    }
}
