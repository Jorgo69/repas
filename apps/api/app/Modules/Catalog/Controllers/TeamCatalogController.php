<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Back-office : catégories, plats modèles, plats d'une boutique.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Controllers;

use App\Modules\Catalog\Enums\CategoryStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Models\DishTemplate;
use App\Modules\Catalog\Services\DishSubject;
use App\Modules\Catalog\Services\DishView;
use App\Modules\Catalog\Services\OptionRules;
use App\Modules\Content\Services\Photos;
use App\Shared\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class TeamCatalogController
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * Catégories, les propositions d'abord.
     *
     * @response array{data: list<array{id: string, name: string, position: int, status: 'proposed'|'active'|'refused'|'hidden'}>}
     */
    public function categories(): JsonResponse
    {
        return new JsonResponse(['data' => Category::query()->orderByRaw("status <> 'proposed'")->orderBy('position')->orderBy('name')->get(['id', 'name', 'position', 'status'])->toArray()]);
    }

    /**
     * Ajoute une catégorie.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function addCategory(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|min:2|max:60|unique:categories,name', 'position' => 'integer|between:0,1000']);

        return new JsonResponse(['id' => Category::query()->create([...$data, 'status' => CategoryStatus::Active])->id], 201);
    }

    /**
     * Accepte, refuse, masque ou renomme une catégorie.
     *
     * @response array{saved: true}
     */
    public function updateCategory(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['name' => ['string', 'min:2', 'max:60', Rule::unique('categories', 'name')->ignore($id)], 'position' => 'integer|between:0,1000', 'status' => 'in:active,refused,hidden']);
        Category::query()->findOrFail($id)->update($data);
        $this->audit->record('category.changed', 'category', $id, $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Plats modèles.
     *
     * @response array{data: list<array{id: string, name: string, category_id: string, photo_file_id: string|null, photo: array{small: string, medium: string|null, large: string|null}|null, suggested_price: int|null, is_active: bool, option_groups: list<array{name: string, min_choices: int, max_choices: int, options: list<array{name: string, extra_price: int}>}>}>}
     */
    public function templates(Photos $photos): JsonResponse
    {
        $templates = DishTemplate::query()->orderByDesc('is_active')->orderBy('name')->get();
        $urls = $photos->urlsOf(array_values($templates->pluck('photo_file_id')->all()));

        return new JsonResponse(['data' => $templates->map(static fn (DishTemplate $template): array => [...$template->only(['id', 'name', 'category_id', 'photo_file_id', 'suggested_price', 'is_active', 'option_groups']), 'photo' => $urls[$template->photo_file_id] ?? null])->all()]);
    }

    /**
     * Ajoute un plat modèle.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function addTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:80|unique:dish_templates,name', 'category_id' => 'required|uuid|exists:categories,id',
            'photo_file_id' => 'nullable|uuid|exists:files,id', 'suggested_price' => 'nullable|integer|between:50,500000', 'is_active' => 'boolean', ...OptionRules::rules(),
        ]);
        $this->checkGroups($data);

        return new JsonResponse(['id' => DishTemplate::query()->create(['option_groups' => [], ...$data])->id], 201);
    }

    /**
     * Change un plat modèle. Les plats déjà créés ne bougent pas.
     *
     * @response array{saved: true}
     */
    public function updateTemplate(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'name' => ['string', 'min:2', 'max:80', Rule::unique('dish_templates', 'name')->ignore($id)], 'category_id' => 'uuid|exists:categories,id',
            'photo_file_id' => 'nullable|uuid|exists:files,id', 'suggested_price' => 'nullable|integer|between:50,500000', 'is_active' => 'boolean', ...OptionRules::rules(),
        ]);
        $this->checkGroups($data);
        DishTemplate::query()->findOrFail($id)->update($data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Plats d'une boutique, pour valider son compte.
     *
     * @response array{data: list<array{id: string, name: string, description: string|null, price: int, status: 'active'|'archived'|'hidden_by_team', photo: array{small: string, medium: string|null, large: string|null}|null}>}
     */
    public function shopDishes(DishView $view, string $id): JsonResponse
    {
        $dishes = Dish::query()->where('shop_id', $id)->orderByDesc('id')->limit(50)->get();
        $views = $view->public($dishes);

        return new JsonResponse(['data' => $dishes->map(static fn (Dish $dish): array => ['id' => $dish->id, 'name' => $dish->name, 'description' => $dish->description, 'price' => $dish->price, 'status' => $dish->status->value, 'photo' => $views[$dish->id]['photo']])->all()]);
    }

    /**
     * Masque un plat, avec la raison montrée à la vendeuse.
     *
     * @response array{saved: true}
     */
    public function hideDish(Request $request, DishSubject $subject, string $id): JsonResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:3|max:200'])['reason'];
        $subject->remove($id, $reason);
        $this->audit->record('dish.hidden', 'dish', $id, ['raison' => $reason]);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Refuse un groupe d'options impossible à remplir.
     *
     * @param  array<string, mixed>  $data
     */
    private function checkGroups(array $data): void
    {
        /** @var list<array{name: string, min_choices: int, max_choices: int, options: list<array{name: string, extra_price: int}>}> $groups */
        $groups = $data['option_groups'] ?? [];
        OptionRules::check($groups);
    }
}
