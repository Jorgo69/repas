<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Une personne : elle peut commander, et vendre si elle ouvre une boutique.
 */

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Shared\Database\Model;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * @property string $id
 * @property string|null $name
 * @property string|null $phone
 * @property string|null $email
 * @property string $status
 */
final class User extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $casts = ['phone_verified_at' => 'immutable_datetime', 'email_verified_at' => 'immutable_datetime'];
}
