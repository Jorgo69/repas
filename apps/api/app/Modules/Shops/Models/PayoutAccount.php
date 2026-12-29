<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Numéro Mobile Money qui reçoit les gains. Chiffré : seuls les quatre derniers chiffres se lisent.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Models;

use App\Modules\Shops\Enums\Network;
use App\Shared\Database\Model;
use Carbon\CarbonImmutable;

/**
 * @property string $id
 * @property string $shop_id
 * @property Network $network
 * @property string $phone_encrypted
 * @property string $phone_last4
 * @property string $holder_name
 * @property CarbonImmutable $usable_from
 * @property bool $is_default
 */
final class PayoutAccount extends Model
{
    protected $casts = ['network' => Network::class, 'phone_encrypted' => 'encrypted', 'usable_from' => 'immutable_datetime', 'is_default' => 'boolean'];

    protected $hidden = ['phone_encrypted'];
}
