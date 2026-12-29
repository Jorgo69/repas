<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Forme des réponses sur un plat. Sans photo acceptée, celle du modèle est montrée.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Models\OptionGroup;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use Illuminate\Database\Eloquent\Collection;

final class DishView
{
    public function __construct(private readonly Photos $photos) {}

    /**
     * Ce que tout le monde peut voir.
     *
     * @param  Collection<int, Dish>  $dishes
     * @return array<string, array{id: string, name: string, description: string|null, category: array{id: string, name: string}, photo: array{small: string, medium: string|null, large: string|null}|null, option_groups: list<array{id: string, name: string, min_choices: int, max_choices: int, options: list<array{id: string, name: string, extra_price: int}>}>}>
     */
    public function public(Collection $dishes): array
    {
        $dishes->loadMissing(['category', 'template', 'groups.options']);
        $ids = $dishes->flatMap(static fn (Dish $dish): array => [$dish->photo_file_id, $dish->template?->photo_file_id])->all();
        $photos = $this->photos->urlsOf(array_values($ids));
        $views = [];
        foreach ($dishes as $dish) {
            $views[$dish->id] = [
                'id' => $dish->id, 'name' => $dish->name, 'description' => $dish->description, 'category' => ['id' => $dish->category->id, 'name' => $dish->category->name],
                'photo' => $photos[$dish->photo_file_id] ?? $photos[$dish->template?->photo_file_id] ?? null,
                'option_groups' => array_values($dish->groups->map(static fn (OptionGroup $group): array => [
                    'id' => $group->id, 'name' => $group->name, 'min_choices' => $group->min_choices, 'max_choices' => $group->max_choices,
                    'options' => array_values($group->options->map(static fn ($option): array => ['id' => $option->id, 'name' => $option->name, 'extra_price' => $option->extra_price])->all()),
                ])->all()),
            ];
        }

        return $views;
    }

    /**
     * Ce que la vendeuse voit : le prix, l'état et le contrôle de sa photo en plus.
     *
     * @param  Collection<int, Dish>  $dishes
     * @return list<array<string, mixed>>
     */
    public function mine(Collection $dishes): array
    {
        $public = $this->public($dishes);
        $files = StoredFile::query()->findMany($dishes->pluck('photo_file_id')->filter())->keyBy('id');

        return array_values($dishes->map(static function (Dish $dish) use ($public, $files): array {
            $file = $files->get($dish->photo_file_id);

            return [...$public[$dish->id], 'price' => $dish->price, 'status' => $dish->status->value, 'template_id' => $dish->template_id,
                'own_photo' => $file === null ? null : ['id' => $file->id, 'state' => $file->review_state->value, 'reason' => $file->refusal_reason]];
        })->all());
    }
}
