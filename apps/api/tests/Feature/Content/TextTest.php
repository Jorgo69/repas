<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Textes publics : coordonnées, mots de la liste, essais répétés, signalements.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\ContactDetector;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Trust\Services\RatingSubject;
use App\Shared\Errors\ApiException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** @var array{refused: list<string>, allowed: list<string>} $cases */
$cases = json_decode((string) file_get_contents(__DIR__.'/../../fixtures/contact-cases.json'), true);

it('trouve un contact déguisé', fn (string $text) => expect(ContactDetector::find($text))->not->toBeNull())->with($cases['refused']);
it('laisse passer prix, heures et quantités', fn (string $text) => expect(ContactDetector::find($text))->toBeNull())->with($cases['allowed']);

it('refuse, fait vérifier ou note selon le mot', function (): void {
    $this->asStaff('support');
    $this->getJson('/v1/team/blocked-terms')->assertForbidden();
    $this->asStaff('admin');
    foreach (['Vaurien' => 'refuse', 'médisance' => 'hold', 'bizarre' => 'note'] as $term => $level) {
        $this->postJson('/v1/team/blocked-terms', ['term' => $term, 'level' => $level])->assertCreated();
    }
    $this->postJson('/v1/team/blocked-terms', ['term' => 'VAURIEN', 'level' => 'note'])->assertConflict();
    $this->postJson('/v1/team/blocked-terms/test', ['text' => 'Quel vaurien, 0197112233'])->assertOk()->assertExactJson(['contact' => 'phone', 'level' => 'refuse']);

    $guard = app(TextGuard::class);
    expect(fn () => $guard->check(['name' => 'Riz', 'description' => 'Un VAURIEN']))->toThrow(function (ApiException $error): void {
        expect(array_keys($error->fields))->toBe(['description']);
    });
    expect($guard->check(['name' => 'Medisance']))->toBe([Signal::Word])
        ->and($guard->check(['name' => 'Goût bizarre', 'description' => null]))->toBe([Signal::WordNoted])
        // Un mot dans un autre ne compte pas
        ->and($guard->check(['name' => 'Bizarrement bon']))->toBe([]);

    $id = DB::table('blocked_terms')->where('term', 'medisance')->value('id');
    $this->patchJson("/v1/team/blocked-terms/{$id}", ['is_active' => false])->assertOk();
    $this->patchJson('/v1/team/blocked-terms/'.Str::uuid7(), ['is_active' => false])->assertNotFound();
    $this->getJson('/v1/team/blocked-terms')->assertOk()->assertJsonCount(3, 'data');
    expect(app(TextGuard::class)->check(['name' => 'medisance']))->toBe([]);
});

it('prévient l’équipe au troisième essai, sans garder le texte', function (): void {
    $user = $this->asUser();
    Auth::guard('user')->setUser($user);
    foreach ([1, 2, 3, 4] as $try) {
        expect(fn () => app(TextGuard::class)->check(['name' => 'Appelez 0197112233']))->toThrow(ApiException::class);
        expect(DB::table('moderation_items')->count())->toBe($try >= 3 ? 1 : 0);
    }
    $this->asGuest();
    $this->asStaff('support');
    $item = $this->getJson('/v1/team/moderation')->assertJsonPath('data.0.type', 'person')->assertJsonPath('data.0.title', 'Afi')->json('data.0');
    expect(json_encode($item))->not->toContain('0197112233');
    $this->postJson("/v1/team/moderation/{$item['id']}/decision", ['decision' => 'accept'])->assertOk();
    $this->getJson('/v1/team/moderation')->assertJsonPath('total', 0);
});

it('masque après trois comptes différents, jamais pour des appareils inventés', function (): void {
    $dish = new class implements ModeratedSubject
    {
        public bool $hidden = false;

        public function type(): SubjectType
        {
            return SubjectType::Rating;
        }

        public function isPublic(string $id): bool
        {
            return ! $this->hidden;
        }

        public function hide(string $id): void
        {
            $this->hidden = true;
        }

        public function accept(string $id): void
        {
            $this->hidden = false;
        }

        public function remove(string $id, string $reason): void {}

        public function describe(array $ids): array
        {
            return [];
        }
    };
    // Remplace les vrais avis par un contenu d'essai
    app()->instance(RatingSubject::class, $dish);
    $report = ['type' => 'rating', 'id' => (string) Str::uuid7(), 'reason' => 'fake'];
    foreach (range(1, 4) as $_) {
        $this->deviceId = (string) Str::uuid7();
        $this->postJson('/v1/reports', $report)->assertCreated();
    }
    expect($dish->hidden)->toBeFalse()->and(DB::table('moderation_items')->count())->toBe(1);
    foreach (range(1, 3) as $_) {
        $this->deviceId = (string) Str::uuid7();
        $this->asUser();
        $this->postJson('/v1/reports', [...$report, 'comment' => 'Pas ce plat'])->assertCreated();
    }
    expect($dish->hidden)->toBeTrue();
    $this->postJson('/v1/reports', $report)->assertNotFound();

    // Accepté par l'équipe : il faut trois nouveaux avis pour le masquer encore
    $this->asGuest();
    $this->asStaff('support');
    $item = $this->getJson('/v1/team/moderation')->json('data.0');
    expect($item['reports'])->toHaveCount(5);
    $this->postJson("/v1/team/moderation/{$item['id']}/decision", ['decision' => 'accept'])->assertOk();
    $this->travel(1)->minutes();
    $this->deviceId = (string) Str::uuid7();
    $this->asGuest();
    $this->asUser();
    $this->postJson('/v1/reports', $report)->assertCreated();
    expect($dish->hidden)->toBeFalse();
});
