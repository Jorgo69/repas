<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:27
 *
 * @ Description: Équipe d'essai : un membre par rôle, même mot de passe et même clé de code, pour ce poste seulement.
 */

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Team\Enums\Role;
use App\Modules\Team\Models\StaffMember;
use Illuminate\Database\Seeder;

final class StaffSeeder extends Seeder
{
    /** Mot de passe et clé des tests, sans valeur ailleurs. */
    public const PASSWORD = 'essai-wadu-local';

    public const TOTP = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /** Crée admin@wadu.test, finance@wadu.test, etc. */
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            StaffMember::query()->create([
                'name' => 'Essai '.$role->value, 'email' => $role->value.'@wadu.test', 'password' => self::PASSWORD,
                'totp_secret_encrypted' => self::TOTP, 'totp_confirmed_at' => now(), 'status' => 'active',
            ])->setRoles([$role->value]);
        }
    }
}
