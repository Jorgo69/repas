<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Un membre de l'équipe et ses rôles.
 */

declare(strict_types=1);

namespace App\Modules\Team\Models;

use App\Modules\Team\Enums\Role;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $totp_secret_encrypted
 * @property CarbonImmutable|null $totp_confirmed_at
 * @property string $status
 */
final class StaffMember extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $casts = ['password' => 'hashed', 'totp_secret_encrypted' => 'encrypted', 'totp_confirmed_at' => 'immutable_datetime'];

    /** @return list<string> */
    public function roles(): array
    {
        return array_values(DB::table('staff_roles')->where('staff_id', $this->id)->orderBy('role')->pluck('role')->all());
    }

    /** Dit si la personne a l'un de ces rôles, ou est administratrice. */
    public function can(string ...$roles): bool
    {
        return array_intersect([Role::Admin->value, ...$roles], $this->roles()) !== [];
    }

    /** @param  list<string>  $roles  Remplace tous les rôles. */
    public function setRoles(array $roles): void
    {
        DB::transaction(function () use ($roles): void {
            DB::table('staff_roles')->where('staff_id', $this->id)->delete();
            DB::table('staff_roles')->insert(array_map(fn (string $role) => ['staff_id' => $this->id, 'role' => $role], array_values(array_unique($roles))));
        });
    }
}
