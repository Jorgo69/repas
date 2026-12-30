<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Repères : les plus connus, une faute de frappe, un lieu qui manque, une proposition validée par l'équipe.
 */

declare(strict_types=1);

use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Models\LandmarkRequest;
use App\Modules\Places\Services\PlaceTodo;
use App\Modules\Watch\Services\Cleaner;
use Database\Seeders\StartSeeder;

beforeEach(fn () => $this->seed(StartSeeder::class));

/** Repères trouvés pour ce texte. */
function named(string $text): array
{
    return array_column(test()->getJson('/v1/landmarks?q='.urlencode($text))->assertOk()->json('data'), 'name');
}

it('montre six repères très connus avant d’écrire', function (): void {
    $city = Landmark::query()->where('name', 'Marché Dantokpa')->value('city_id');
    $this->getJson("/v1/landmarks?city_id={$city}")->assertOk()->assertJsonCount(6, 'data')->assertJsonPath('is_close', false)->assertJsonPath('data.0.city', 'Cotonou');
});

it('trouve malgré un mot en trop ou une faute', function (string $typed): void {
    expect(named($typed))->toContain('Fifadji');
    $this->getJson('/v1/landmarks?q='.urlencode($typed))->assertJsonPath('is_close', true)->assertJsonMissingPath('data.0.search_name');
})->with(['marché fifadji', 'fifado', 'pas loin de fifadji', 'Fifadgi']);

it('ne propose rien au hasard', function (): void {
    expect(named('marché'))->each->toContain('Marché')->and(named('carrefour inconnu'))->toBe([])->and(named('zzzzzz'))->toBe([]);
});

it('note un lieu manquant une seule fois, avec un compteur', function (): void {
    $this->postJson('/v1/landmark-misses', ['q' => 'Pharmacie Les Archanges'])->assertOk()->assertJsonPath('noted', true);
    $this->postJson('/v1/landmark-misses', ['q' => 'pharmacie les archanges '])->assertJsonPath('noted', true);
    expect(LandmarkRequest::query()->sole()->only(['name', 'times', 'shop_id']))->toBe(['name' => 'Pharmacie Les Archanges', 'times' => 2, 'shop_id' => null]);
    // Ni un numéro, ni un email, ni un repère qui existe
    foreach (['01 97 00 00 00', 'afi@exemple.com', 'abc', 'Marché Dantokpa'] as $text) {
        $this->postJson('/v1/landmark-misses', ['q' => $text])->assertJsonPath('noted', false);
    }
    expect(LandmarkRequest::query()->count())->toBe(1);
    $this->travel(200)->days();
    expect(app(Cleaner::class)->clean()['landmark_requests'])->toBe(1);
});

it('laisse une vendeuse proposer, et ne sert le repère qu’une fois validé', function (): void {
    $shop = shop();
    $this->asUser($shop->user);
    $sent = ['name' => 'Pharmacie Les Archanges', 'note' => 'En face de l’école de Zogbo', 'latitude' => 6.392, 'longitude' => 2.395];
    $this->postJson('/v1/my-shop/landmark-requests', ['name' => 'Fifadji', 'note' => 'Le quartier'])->assertUnprocessable()->assertJsonPath('error.fields.name', 'Ce repère existe déjà.');
    $id = $this->postJson('/v1/my-shop/landmark-requests', $sent)->assertCreated()->json('id');
    $this->postJson('/v1/my-shop/landmark-requests', $sent)->assertUnprocessable()->assertJsonPath('error.fields.name', 'Vous l’avez déjà proposé.');
    $this->getJson('/v1/my-shop/landmark-requests')->assertJsonPath('data.0.status', 'open');
    expect(named('archanges'))->toBe([])->and(app(PlaceTodo::class)->todo()[0]['count'])->toBe(1);
    // Une autre boutique ne voit pas ses propositions
    $this->asUser(shop('Chez Rose', 'rose@example.test')->user);
    $this->getJson('/v1/my-shop/landmark-requests')->assertJsonCount(0, 'data');

    $this->asGuest();
    $this->asStaff('support');
    $this->getJson('/v1/team/landmark-requests')->assertForbidden();
    $this->asStaff('admin');
    $this->getJson('/v1/team/landmark-requests')->assertJsonPath('data.0.shop', 'Chez Afi')->assertJsonPath('data.0.note', $sent['note']);
    $decision = ['accept' => true, 'city_id' => $shop->city_id, 'name' => $sent['name'], 'latitude' => 6.3921, 'longitude' => 2.3951];
    $this->postJson("/v1/team/landmark-requests/{$id}/decision", [...$decision, 'name' => 'Fifadji'])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['name']]]);
    $this->postJson("/v1/team/landmark-requests/{$id}/decision", $decision)->assertOk();
    $this->postJson("/v1/team/landmark-requests/{$id}/decision", ['accept' => false])->assertConflict();
    expect(named('archanges'))->toBe(['Pharmacie Les Archanges'])->and(Landmark::query()->where('name', $sent['name'])->sole()->only(['is_checked', 'latitude']))->toBe(['is_checked' => true, 'latitude' => 6.3921]);
});

it('écarte une proposition, et en limite le nombre en attente', function (): void {
    $this->asUser(shop()->user);
    foreach (range(1, 10) as $i) {
        $id = $this->postJson('/v1/my-shop/landmark-requests', ['name' => "Boulangerie numéro {$i}", 'note' => 'Au bord de la voie'])->assertCreated()->json('id');
    }
    $this->postJson('/v1/my-shop/landmark-requests', ['name' => 'Encore une', 'note' => 'Au bord de la voie'])->assertUnprocessable();
    $this->asGuest();
    $this->asStaff('admin');
    $this->postJson("/v1/team/landmark-requests/{$id}/decision", ['accept' => false])->assertOk();
    expect(LandmarkRequest::query()->find($id)->status)->toBe('refused')->and(named('boulangerie'))->toBe([]);
});

it('laisse l’équipe vérifier un repère et choisir les plus connus', function (): void {
    $this->asStaff('admin');
    $one = Landmark::query()->where('name', 'Fifadji')->sole();
    $this->patchJson("/v1/team/landmarks/{$one->id}", ['is_main' => true, 'is_checked' => true])->assertOk();
    $this->getJson("/v1/team/landmarks?city_id={$one->city_id}&q=fifadji")->assertJsonPath('data.0.is_checked', true)->assertJsonPath('data.0.is_main', true);
    $this->postJson('/v1/team/landmarks', ['city_id' => $one->city_id, 'name' => 'Fifadji', 'latitude' => 6.39, 'longitude' => 2.4])->assertUnprocessable()->assertJsonPath('error.fields.name', 'Cette valeur existe déjà.');
});
