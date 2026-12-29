<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Plats de la vendeuse, plats modèles et catégories.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Controllers;

use App\Modules\Catalog\Commands\SaveDish;
use App\Modules\Catalog\Enums\CategoryStatus;
use App\Modules\Catalog\Enums\DishStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Catalog\Models\DishTemplate;
use App\Modules\Catalog\Services\DishView;
use App\Modules\Catalog\Services\OptionRules;
use App\Modules\Content\Services\Photos;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Shops\Services\MyShop;
use App\Shared\Bus\CommandBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class DishController
{
    public function __construct(private readonly MyShop $mine, private readonly CommandBus $commands, private readonly DishView $view) {}

    /**
     * Catégories actives.
     *
     * @response array{data: list<array{id: string, name: string}>}
     */
    public function categories(): JsonResponse
    {
        return new JsonResponse(['data' => Category::query()->where('status', CategoryStatus::Active)->orderBy('position')->orderBy('name')->get(['id', 'name'])->toArray()]);
    }

    /**
     * Plats modèles, avec leurs options habituelles.
     *
     * @response array{data: list<array{id: string, name: string, category_id: string, photo: array{small: string, medium: string|null, large: string|null}|null, suggested_price: int|null, option_groups: list<array{name: string, min_choices: int, max_choices: int, options: list<array{name: string, extra_price: int}>}>}>}
     */
    public function templates(Photos $photos): JsonResponse
    {
        $templates = DishTemplate::query()->where('is_active', true)->orderBy('name')->get();
        $urls = $photos->urlsOf(array_values($templates->pluck('photo_file_id')->all()));

        return new JsonResponse(['data' => $templates->map(static fn (DishTemplate $template): array => [
            'id' => $template->id, 'name' => $template->name, 'category_id' => $template->category_id, 'photo' => $urls[$template->photo_file_id] ?? null,
            'suggested_price' => $template->suggested_price, 'option_groups' => $template->option_groups,
        ])->all()]);
    }

    /**
     * Mes plats.
     *
     * @response array{data: list<array{id: string, name: string, description: string|null, category: array{id: string, name: string}, photo: array{small: string, medium: string|null, large: string|null}|null, option_groups: list<array{id: string, name: string, min_choices: int, max_choices: int, options: list<array{id: string, name: string, extra_price: int}>}>, price: int, status: 'active'|'archived'|'hidden_by_team', template_id: string|null, own_photo: array{id: string, state: 'checking'|'published'|'held'|'refused', reason: string|null}|null}>}
     */
    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => $this->view->mine(Dish::query()->where('shop_id', $this->mine->get()->id)->orderByRaw("status = 'archived'")->orderByDesc('id')->get())]);
    }

    /**
     * Ajoute un plat, vendable tout de suite.
     *
     * @status 201
     *
     * @response array{id: string}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:80', 'category_id' => ['required', 'uuid', $this->activeCategory()], 'price' => 'required|integer|between:50,500000',
            'template_id' => 'nullable|uuid|exists:dish_templates,id', 'description' => 'nullable|string|max:500', 'photo_file_id' => 'nullable|uuid', ...OptionRules::rules(),
        ]);

        return new JsonResponse(['id' => $this->save(null, $data)->id], 201);
    }

    /**
     * Change un plat. Les commandes déjà payées gardent leur prix.
     *
     * @response array{saved: true}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'name' => 'string|min:2|max:80', 'category_id' => ['uuid', $this->activeCategory()], 'price' => 'integer|between:50,500000', 'description' => 'nullable|string|max:500',
            'photo_file_id' => 'nullable|uuid', 'status' => Rule::in([DishStatus::Active->value, DishStatus::Archived->value]), ...OptionRules::rules(),
        ]);
        $this->save($id, $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Propose une catégorie qui manque.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function proposeCategory(Request $request, TextGuard $guard): JsonResponse
    {
        $name = trim($request->validate(['name' => 'required|string|min:2|max:60'])['name']);
        $guard->check(['name' => $name]);
        if (Category::query()->where('name', 'ilike', addcslashes($name, '%_\\'))->exists()) {
            throw ApiException::field('name', 'Cette catégorie existe ou est déjà proposée.', ErrorCode::AlreadyExists);
        }
        Category::query()->create(['name' => $name, 'status' => CategoryStatus::Proposed, 'proposed_by_shop_id' => $this->mine->get()->id]);

        return new JsonResponse(['saved' => true], 201);
    }

    /** @param  array<string, mixed>  $data */
    private function save(?string $id, array $data): Dish
    {
        /** @var list<array{id?: string|null, name: string, min_choices: int, max_choices: int, options: list<array{id?: string|null, name: string, extra_price: int}>}>|null $groups */
        $groups = $data['option_groups'] ?? null;

        /** @var Dish */
        return $this->commands->dispatch(new SaveDish($this->mine->get(), $id, Arr::except($data, 'option_groups'), $groups));
    }

    private function activeCategory(): Exists
    {
        return Rule::exists('categories', 'id')->where('status', CategoryStatus::Active->value);
    }
}
