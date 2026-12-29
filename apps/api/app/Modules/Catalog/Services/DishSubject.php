<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Vérification d'un plat : le masquer, le remettre, le retirer avec la raison.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\DishStatus;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Shops\Services\ShopAccess;

final class DishSubject implements ModeratedSubject
{
    public function __construct(private readonly DishView $view, private readonly ShopAccess $access) {}

    public function type(): SubjectType
    {
        return SubjectType::Dish;
    }

    public function isPublic(string $id): bool
    {
        $dish = Dish::query()->with('shop')->find($id);

        return $dish !== null && $dish->status === DishStatus::Active && $dish->shop->isPublic();
    }

    public function hide(string $id): void
    {
        Dish::query()->whereKey($id)->update(['status' => DishStatus::HiddenByTeam]);
    }

    public function accept(string $id): void
    {
        Dish::query()->whereKey($id)->where('status', DishStatus::HiddenByTeam)->update(['status' => DishStatus::Active]);
    }

    public function remove(string $id, string $reason): void
    {
        $this->hide($id);
        $dish = Dish::query()->with('shop.user')->findOrFail($id);
        $this->access->tell($dish->shop, 'dish_hidden', ['dish' => $dish->name, 'reason' => $reason], path: '/ma-boutique/plats');
    }

    public function describe(array $ids): array
    {
        $dishes = Dish::query()->with('shop')->findMany($ids);
        $views = $this->view->public($dishes);
        $seen = [];
        foreach ($dishes as $dish) {
            $options = array_merge(...array_map(static fn (array $group): array => [$group['name'], ...array_column($group['options'], 'name')], $views[$dish->id]['option_groups']));
            $seen[$dish->id] = ['title' => $dish->name.', '.$dish->shop->name, 'text' => trim($dish->description."\n".implode(', ', $options)), 'photo' => $views[$dish->id]['photo']['medium'] ?? null];
        }

        return $seen;
    }
}
