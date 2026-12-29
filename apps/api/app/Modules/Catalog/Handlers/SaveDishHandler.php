<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Enregistre un plat et ses options, après contrôle des textes et de la photo.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Handlers;

use App\Modules\Catalog\Commands\SaveDish;
use App\Modules\Catalog\Enums\DishStatus;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Models\Option;
use App\Modules\Catalog\Models\OptionGroup;
use App\Modules\Catalog\Services\OptionRules;
use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use App\Modules\Content\Services\Photos;
use App\Modules\Content\Services\TextGuard;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class SaveDishHandler implements CommandHandler
{
    public function __construct(private readonly TextGuard $guard, private readonly Moderation $moderation, private readonly Photos $photos) {}

    /**
     * @param  SaveDish  $command
     *
     * @throws ApiException 404 plat d'une autre boutique, 409 plat masqué par l'équipe, 422 texte ou photo refusés
     */
    public function handle(Command $command): Dish
    {
        $groups = $command->groups ?? [];
        OptionRules::check($groups);
        $signals = $this->guard->check(['name' => $command->values['name'] ?? null, 'description' => $command->values['description'] ?? null, ...OptionRules::texts($groups)]);

        return DB::transaction(function () use ($command, $signals): Dish {
            $dish = $command->dishId === null
                ? new Dish(['shop_id' => $command->shop->id, 'status' => DishStatus::Active])
                : Dish::query()->where('shop_id', $command->shop->id)->lockForUpdate()->findOrFail($command->dishId);
            // Seule l'équipe remet un plat qu'elle a masqué
            if ($dish->status === DishStatus::HiddenByTeam && isset($command->values['status'])) {
                throw new ApiException(ErrorCode::WrongStep, 'Notre équipe a masqué ce plat.');
            }
            $dish->fill($command->values);
            if ($dish->isDirty('photo_file_id') && $dish->photo_file_id !== null) {
                $this->photos->mine($dish->photo_file_id, $command->shop->user_id, FilePurpose::Dish, 'photo_file_id');
            }
            $dish->save();
            if ($command->groups !== null) {
                $this->saveGroups($dish, $command->groups);
            }
            $this->moderation->flag(SubjectType::Dish, $dish->id, $signals);

            return $dish;
        });
    }

    /**
     * Garde les identifiants connus : une commande passée retrouve toujours ses options.
     *
     * @param  list<array{id?: string|null, name: string, min_choices: int, max_choices: int, options: list<array{id?: string|null, name: string, extra_price: int}>}>  $groups
     */
    private function saveGroups(Dish $dish, array $groups): void
    {
        $known = OptionGroup::query()->where('dish_id', $dish->id)->with('options')->get()->keyBy('id');
        OptionGroup::query()->where('dish_id', $dish->id)->update(['is_archived' => true]);
        foreach ($groups as $position => $wanted) {
            $group = $known->get($wanted['id'] ?? '') ?? new OptionGroup(['dish_id' => $dish->id]);
            $options = $group->exists ? $group->options->keyBy('id') : collect();
            $group->fill(['name' => $wanted['name'], 'min_choices' => $wanted['min_choices'], 'max_choices' => $wanted['max_choices'], 'position' => $position]);
            $group->setAttribute('is_archived', false)->save();
            // La lecture d'avant la mise à jour ne sait pas que la ligne a été archivée
            OptionGroup::query()->whereKey($group->id)->update(['is_archived' => false]);
            Option::query()->where('option_group_id', $group->id)->update(['is_archived' => true]);
            foreach ($wanted['options'] as $place => $choice) {
                $option = $options->get($choice['id'] ?? '') ?? new Option(['option_group_id' => $group->id]);
                $option->fill(['name' => $choice['name'], 'extra_price' => $choice['extra_price'], 'position' => $place])->save();
                Option::query()->whereKey($option->id)->update(['is_archived' => false]);
            }
        }
    }
}
