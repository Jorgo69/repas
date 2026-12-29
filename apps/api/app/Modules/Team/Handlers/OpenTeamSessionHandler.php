<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Vérifie le mot de passe puis le code de l'application d'authentification. À la première connexion, donne le secret à enregistrer.
 */

declare(strict_types=1);

namespace App\Modules\Team\Handlers;

use App\Modules\Identity\Services\Sessions;
use App\Modules\Team\Commands\OpenTeamSession;
use App\Modules\Team\Models\StaffMember;
use App\Shared\Audit\Audit;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class OpenTeamSessionHandler implements CommandHandler
{
    public function __construct(private readonly Sessions $sessions, private readonly Google2FA $totp, private readonly Audit $audit, private readonly Settings $settings) {}

    /**
     * @param  OpenTeamSession  $command
     * @return array{step: 'open'|'code'|'setup', token?: string, secret?: string, uri?: string}
     *
     * @throws ApiException même phrase pour un email, un mot de passe ou un code faux
     */
    public function handle(Command $command): array
    {
        $staff = StaffMember::query()->where('email', mb_strtolower($command->email))->where('status', 'active')->first();
        // Un mot de passe est toujours comparé : le temps de réponse ne révèle pas si le compte existe
        $valid = Hash::check($command->password, $staff->password ?? Cache::rememberForever('empty_password_hash', static fn (): string => Hash::make(Str::random(40))));
        if ($staff === null || ! $valid) {
            throw new ApiException(ErrorCode::WrongCredentials);
        }
        if ($command->code === null) {
            return $staff->totp_confirmed_at === null ? $this->setup($staff) : ['step' => 'code'];
        }
        $window = $this->totp->verifyKey((string) $staff->totp_secret_encrypted, $command->code, 1);
        // Un code déjà utilisé ne sert pas deux fois, même dans ses 30 secondes
        if (! $window || ! Cache::add("totp:{$staff->id}:{$command->code}", 1, 120)) {
            throw new ApiException(ErrorCode::WrongCredentials);
        }
        if ($staff->totp_confirmed_at === null) {
            $staff->update(['totp_confirmed_at' => now()]);
        }
        $this->audit->record('team.login', 'staff', $staff->id, [], $staff->id);

        return ['step' => 'open', 'token' => $this->sessions->open('staff', $staff->id)];
    }

    /** @return array{step: 'setup', secret: string, uri: string} */
    private function setup(StaffMember $staff): array
    {
        $staff->update(['totp_secret_encrypted' => $staff->totp_secret_encrypted ?? $this->totp->generateSecretKey(32)]);
        $secret = (string) $staff->totp_secret_encrypted;

        return ['step' => 'setup', 'secret' => $secret, 'uri' => $this->totp->getQRCodeUrl($this->settings->string('app_name').' équipe', $staff->email, $secret)];
    }
}
