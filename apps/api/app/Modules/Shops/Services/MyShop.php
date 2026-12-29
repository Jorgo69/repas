<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Retrouve la boutique de la personne connectée. Celle d'une autre est introuvable.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Shops\Models\Shop;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\Auth;

final class MyShop
{
    /** @throws ApiException 404 sans boutique */
    public function get(): Shop
    {
        return Shop::query()->where('user_id', $this->userId())->first() ?? throw new ApiException(ErrorCode::NotFound, 'Ouvrez d’abord votre boutique.');
    }

    /** Personne connectée. */
    public function userId(): string
    {
        return (string) Auth::guard('user')->id();
    }
}
