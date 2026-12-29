<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Enregistre un membre de l'équipe. Il reste toujours au moins un administrateur actif.
 */

declare(strict_types=1);

namespace App\Modules\Team\Handlers;

use App\Modules\Identity\Services\Sessions;
use App\Modules\Team\Commands\SaveStaffMember;
use App\Modules\Team\Models\StaffMember;
use App\Shared\Audit\Audit;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class SaveStaffMemberHandler implements CommandHandler
{
    public function __construct(private readonly Audit $audit, private readonly Sessions $sessions) {}

    /**
     * @param  SaveStaffMember  $command
     *
     * @throws ApiException si l'action enlève le dernier administrateur
     */
    public function handle(Command $command): StaffMember
    {
        return DB::transaction(function () use ($command): StaffMember {
            $staff = $command->id === null ? new StaffMember(['status' => 'active']) : StaffMember::query()->lockForUpdate()->findOrFail($command->id);
            $staff->fill(Arr::except($command->values, 'reset_code'));
            // Téléphone perdu : un nouveau secret sera donné à la prochaine connexion
            if ($command->values['reset_code'] ?? false) {
                $staff->fill(['totp_secret_encrypted' => null, 'totp_confirmed_at' => null]);
            }
            $staff->save();
            if ($command->roles !== null) {
                $staff->setRoles($command->roles);
            }
            $admins = DB::table('staff_roles')->join('staff_members', 'staff_members.id', '=', 'staff_id')->where('role', 'admin')->where('status', 'active')->count();
            if ($admins === 0) {
                throw new ApiException(ErrorCode::WrongStep, 'Il faut garder au moins un administrateur actif.');
            }
            // Droits ou accès changés : la personne se reconnecte
            if ($command->id !== null) {
                $this->sessions->closeAll('staff', $staff->id);
            }
            $this->audit->record($command->id === null ? 'staff.created' : 'staff.updated', 'staff', $staff->id, ['champs' => array_keys($command->values), 'roles' => $command->roles], $command->byStaffId);

            return $staff;
        });
    }
}
