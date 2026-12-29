<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Plats : modèle, plat libre, options, catégories proposées, masquage.
 */

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Dish;
use App\Modules\Places\Models\City;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->seed(StartSeeder::class);
    $this->seller = $this->asUser();
    $this->postJson('/v1/my-shop', ['name' => 'Chez Afi', 'city_id' => City::query()->value('id'), 'place_description' => 'Portail bleu'])->assertCreated();
    $this->category = Category::query()->value('id');
});

it('part d’un modèle, ajuste les options et garde les anciennes', function (): void {
    $template = collect($this->getJson('/v1/my-shop/dish-templates')->assertOk()->json('data'))->firstWhere('name', 'Atassi');
    $dish = ['name' => 'Atassi royal', 'category_id' => $template['category_id'], 'template_id' => $template['id'], 'price' => 1500, 'option_groups' => $template['option_groups']];
    $id = $this->postJson('/v1/my-shop/dishes', $dish)->assertCreated()->json('id');
    $mine = $this->getJson('/v1/my-shop/dishes')->assertOk()->assertJsonPath('data.0.name', 'Atassi royal')->assertJsonCount(3, 'data.0.option_groups')->json('data.0');

    // Enlève un groupe, une option, et change un supplément
    $groups = array_slice($mine['option_groups'], 0, 2);
    $kept = $groups[0]['options'][0]['id'];
    $removed = array_pop($groups[0]['options'])['id'];
    $groups[0]['options'][0]['extra_price'] = 100;
    $this->patchJson("/v1/my-shop/dishes/{$id}", ['price' => 1600, 'option_groups' => $groups])->assertOk();
    $after = $this->getJson('/v1/my-shop/dishes')->assertJsonPath('data.0.price', 1600)->assertJsonCount(2, 'data.0.option_groups')->json('data.0.option_groups.0.options');
    expect($after[0])->toMatchArray(['id' => $kept, 'extra_price' => 100])->and(array_column($after, 'id'))->not->toContain($removed);
    expect(DB::table('options')->where('id', $removed)->value('is_archived'))->toBeTrue();
    // Sans toucher aux options, elles restent
    $this->patchJson("/v1/my-shop/dishes/{$id}", ['description' => 'Bien chaud'])->assertOk();
    $this->getJson('/v1/my-shop/dishes')->assertJsonCount(2, 'data.0.option_groups');
});

it('refuse un choix impossible, un contact caché dans une option et un prix étrange', function (): void {
    $dish = ['name' => 'Riz', 'category_id' => $this->category, 'price' => 1000];
    $group = ['name' => 'Sauce', 'min_choices' => 2, 'max_choices' => 2, 'options' => [['name' => 'Tomate', 'extra_price' => 0]]];
    $this->postJson('/v1/my-shop/dishes', [...$dish, 'option_groups' => [$group]])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['option_groups.0.min_choices']]]);
    $group = ['name' => 'Sauce', 'min_choices' => 0, 'max_choices' => 1, 'options' => [['name' => 'Appelez 01 97 11 22 33', 'extra_price' => 0]]];
    $this->postJson('/v1/my-shop/dishes', [...$dish, 'option_groups' => [$group]])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['option_groups.0.options.0.name']]]);
    $this->postJson('/v1/my-shop/dishes', [...$dish, 'price' => 10])->assertUnprocessable();
    expect(Dish::query()->count())->toBe(0);
});

it('ne touche jamais au plat d’une autre boutique', function (): void {
    $id = $this->postJson('/v1/my-shop/dishes', ['name' => 'Riz', 'category_id' => $this->category, 'price' => 1000])->json('id');
    $this->asUser();
    $this->patchJson("/v1/my-shop/dishes/{$id}", ['price' => 50])->assertNotFound();
    $this->postJson('/v1/my-shop', ['name' => 'Chez Awa', 'city_id' => City::query()->value('id'), 'place_description' => 'Portail vert'])->assertCreated();
    $this->patchJson("/v1/my-shop/dishes/{$id}", ['price' => 50])->assertNotFound();
});

it('propose une catégorie, que l’équipe accepte', function (): void {
    $this->postJson('/v1/my-shop/category-proposals', ['name' => 'grillades'])->assertConflict();
    $this->postJson('/v1/my-shop/category-proposals', ['name' => 'Plats végétariens'])->assertCreated();
    $this->getJson('/v1/categories')->assertJsonMissing(['name' => 'Plats végétariens']);
    $this->asGuest();
    $this->asStaff('catalog');
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'categories');
    $category = $this->getJson('/v1/team/categories')->assertJsonPath('data.0.status', 'proposed')->json('data.0.id');
    $this->patchJson("/v1/team/categories/{$category}", ['status' => 'active'])->assertOk();
    $this->postJson('/v1/team/categories', ['name' => 'Fêtes'])->assertCreated();
    $this->getJson('/v1/categories')->assertJsonFragment(['name' => 'Plats végétariens']);
    $id = $this->postJson('/v1/team/dish-templates', ['name' => 'Salade', 'category_id' => $category, 'suggested_price' => 800])->assertCreated()->json('id');
    $this->patchJson("/v1/team/dish-templates/{$id}", ['is_active' => false])->assertOk();
    $this->getJson('/v1/team/dish-templates')->assertJsonFragment(['name' => 'Salade', 'is_active' => false]);
});

it('masque un plat signalé, que la vendeuse ne remet pas seule', function (): void {
    $id = $this->postJson('/v1/my-shop/dishes', ['name' => 'Riz', 'category_id' => $this->category, 'price' => 1000])->json('id');
    // Invisible tant que le compte n'est pas validé
    $this->postJson('/v1/reports', ['type' => 'dish', 'id' => $id, 'reason' => 'fake'])->assertNotFound();
    $shop = Shop::query()->sole();
    $shop->update(['status' => 'approved']);
    $this->postJson('/v1/reports', ['type' => 'dish', 'id' => $id, 'reason' => 'fake'])->assertCreated();
    $this->postJson('/v1/reports', ['type' => 'shop', 'id' => $shop->id, 'reason' => 'other'])->assertCreated();
    $this->asGuest();
    $this->asStaff('support');
    $items = collect($this->getJson('/v1/team/moderation')->assertJsonPath('total', 2)->json('data'));
    $this->getJson("/v1/team/shops/{$shop->id}/dishes")->assertJsonPath('data.0.name', 'Riz');
    $this->postJson('/v1/team/moderation/'.$items->firstWhere('type', 'dish')['id'].'/decision', ['decision' => 'remove', 'reason' => 'Photo trompeuse'])->assertOk();
    $this->postJson('/v1/team/moderation/'.$items->firstWhere('type', 'shop')['id'].'/decision', ['decision' => 'accept'])->assertOk();
    expect($shop->refresh()->isPublic())->toBeTrue()->and(DB::table('messages_sent')->where('template', 'dish_hidden')->count())->toBe(1);
    $this->asGuest();
    $this->asUser($this->seller);
    $this->getJson('/v1/my-shop/dishes')->assertJsonPath('data.0.status', 'hidden_by_team');
    $this->patchJson("/v1/my-shop/dishes/{$id}", ['status' => 'active'])->assertConflict();
});
