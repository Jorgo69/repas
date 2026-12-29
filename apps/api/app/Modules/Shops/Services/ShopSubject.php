<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Vérification d'une boutique : la masquer, la rendre visible, la suspendre.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Photos;
use App\Modules\Shops\Models\Shop;

final class ShopSubject implements ModeratedSubject
{
    public function __construct(private readonly Photos $photos, private readonly ShopAccess $access) {}

    public function type(): SubjectType
    {
        return SubjectType::Shop;
    }

    public function isPublic(string $id): bool
    {
        return (bool) Shop::query()->find($id)?->isPublic();
    }

    public function hide(string $id): void
    {
        Shop::query()->whereKey($id)->update(['is_hidden' => true]);
    }

    public function accept(string $id): void
    {
        Shop::query()->whereKey($id)->update(['is_hidden' => false]);
    }

    public function remove(string $id, string $reason): void
    {
        $this->access->suspend(Shop::query()->findOrFail($id), $reason);
    }

    public function describe(array $ids): array
    {
        $shops = Shop::query()->findMany($ids);
        $photos = $this->photos->urlsOf(array_values($shops->pluck('photo_file_id')->all()));

        return $shops->mapWithKeys(static fn (Shop $shop) => [$shop->id => ['title' => $shop->name, 'text' => null, 'photo' => $photos[$shop->photo_file_id]['medium'] ?? null]])->all();
    }
}
