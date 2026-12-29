<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Crée le premier administrateur : php artisan team:create-admin.
 */

declare(strict_types=1);

namespace App\Modules\Team\Console;

use App\Modules\Team\Commands\SaveStaffMember;
use App\Shared\Bus\CommandBus;
use Illuminate\Console\Command;

final class CreateAdmin extends Command
{
    protected $signature = 'team:create-admin {email} {name}';

    protected $description = 'Crée un administrateur ; le mot de passe se tape sans s’afficher';

    /** Demande le mot de passe au clavier : il ne reste pas dans l'historique du terminal. */
    public function handle(CommandBus $bus): int
    {
        $password = (string) $this->secret('Mot de passe, 12 caractères au moins');
        if (mb_strlen($password) < 12) {
            $this->error('Trop court.');

            return self::FAILURE;
        }
        $bus->dispatch(new SaveStaffMember(null, ['name' => (string) $this->argument('name'), 'email' => mb_strtolower((string) $this->argument('email')), 'password' => $password], ['admin'], null));
        $this->info('Administrateur créé.');

        return self::SUCCESS;
    }
}
