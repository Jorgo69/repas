<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Demande : ajouter un membre de l'équipe, ou changer ses rôles, son état ou son mot de passe.
 */

declare(strict_types=1);

namespace App\Modules\Team\Commands;

use App\Shared\Bus\Command;

final readonly class SaveStaffMember implements Command
{
    /**
     * @param  array{name?: string, email?: string, password?: string, status?: string, reset_code?: bool}  $values
     * @param  list<string>|null  $roles
     */
    public function __construct(public ?string $id, public array $values, public ?array $roles, public ?string $byStaffId) {}
}
