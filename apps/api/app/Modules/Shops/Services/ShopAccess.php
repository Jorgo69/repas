<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ferme ou rouvre l'accès d'une boutique au public, et prévient la vendeuse.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Models\Shop;
use App\Shared\Audit\Audit;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Str;

final class ShopAccess
{
    public function __construct(private readonly Messenger $messenger, private readonly Audit $audit) {}

    /** Suspend. Les commandes déjà payées continuent leur chemin. */
    public function suspend(Shop $shop, string $reason): void
    {
        $shop->update(['status' => ShopStatus::Suspended, 'status_reason' => $reason, 'is_hidden' => false]);
        $this->audit->record('shop.suspended', 'shop', $shop->id, ['raison' => $reason]);
        $this->tell($shop, 'shop_suspended', ['reason' => $reason]);
    }

    /** Rouvre une boutique suspendue. */
    public function restore(Shop $shop): void
    {
        if ($shop->status !== ShopStatus::Suspended) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $shop->update(['status' => ShopStatus::Approved, 'status_reason' => null]);
        $this->audit->record('shop.restored', 'shop', $shop->id);
        $this->tell($shop, 'shop_restored');
    }

    /**
     * Écrit à la vendeuse, par le meilleur moyen connu.
     *
     * @param  array<string, string|int>  $data
     */
    public function tell(Shop $shop, string $template, array $data = [], ?string $uniqueKey = null, string $path = '/ma-boutique'): void
    {
        $this->messenger->reach($shop->user->email, $shop->user->phone, $template, ['shop' => $shop->name, 'url' => config('app.web_url').$path, ...$data], $uniqueKey ?? (string) Str::uuid7());
    }
}
