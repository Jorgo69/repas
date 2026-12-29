<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Une photo, de l'envoi au public : nettoyée, analysée, allégée, publiée, refusée ou vérifiée.
 */

declare(strict_types=1);

use App\Modules\Content\Contracts\ImageAnalysis;
use App\Modules\Content\Jobs\CheckPhoto;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\HttpImageAnalysis;
use App\Modules\Content\Services\ImageFindings;
use App\Modules\Content\Services\Images;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Jcupitt\Vips\Image;

/** Dessine une photo différente selon la graine, avec une position GPS factice cachée dedans. */
function photo(int $seed = 1, int $width = 1200, int $height = 900): UploadedFile
{
    // Quelques taches de gris, étirées : assez de formes pour avoir une empreinte
    $jpeg = Image::gaussnoise(12, 9, ['seed' => $seed, 'mean' => 128, 'sigma' => 60])->resize($width / 12, ['vscale' => $height / 9])->cast('uchar')->writeToBuffer('.jpg[Q=92]');
    // Commentaire JPEG : tout ce qui n'est pas l'image doit disparaître
    $hidden = 'GPS 6.3703,2.3912';

    return UploadedFile::fake()->createWithContent('photo.jpg', substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($hidden) + 2).$hidden.substr($jpeg, 2).'<?php echo 1;');
}

/** Remplace le service d'analyse par une réponse choisie. */
function finds(ImageFindings $findings): void
{
    app()->bind(ImageAnalysis::class, fn () => new class($findings) implements ImageAnalysis
    {
        public function __construct(private readonly ImageFindings $findings) {}

        public function look(string $image): ImageFindings
        {
            return $this->findings;
        }
    });
}

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    finds(new ImageFindings);
});

it('publie trois tailles légères, sans rien de caché', function (): void {
    $this->asUser();
    $id = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'dish'])->assertCreated()->json('id');
    $this->getJson("/v1/files/{$id}")->assertJsonPath('state', 'published');

    foreach (Images::SIZES as $size => [$width]) {
        $content = Storage::disk('public')->get("photos/{$id}/{$size}.webp");
        expect($content)->not->toContain('GPS')->not->toContain('<?php')
            ->and(getimagesizefromstring($content)[0])->toBe(min($width, 1200));
    }
    // L'original n'est plus nulle part
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('répond avant l’analyse et ne montre rien au public entre-temps', function (): void {
    Queue::fake();
    $this->asUser();
    $file = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'dish'])->assertCreated()->assertJsonPath('state', 'checking')->json();
    Queue::assertPushed(CheckPhoto::class);
    expect(Storage::disk('public')->allFiles())->toBe([]);

    // L'auteur, lui, voit déjà sa photo, par un lien qui ne se devine pas
    $path = strstr($file['preview'], '/v1/');
    $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(strtok($path, '?'))->assertForbidden();
    $this->travel(11)->minutes();
    $this->get($path)->assertForbidden();

    // Une autre personne ne voit pas la fiche
    $this->asUser();
    $this->getJson("/v1/files/{$file['id']}")->assertNotFound();
});

it('refuse une photo avec un numéro lisible ou un QR code', function (ImageFindings $findings, string $word): void {
    finds($findings);
    $this->asUser();
    $id = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'dish'])->json('id');
    expect($this->getJson("/v1/files/{$id}")->assertJsonPath('state', 'refused')->assertJsonPath('preview', null)->json('reason'))->toContain($word);
    expect(Storage::disk('public')->allFiles())->toBe([])->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    [new ImageFindings(text: "Riz\n01 97 11 22 33"), 'numéro'],
    [new ImageFindings(codes: ['https://wa.me/22997112233']), 'QR code'],
]);

it('fait vérifier un doute, puis suit la décision de l’équipe', function (string $decision, string $state): void {
    finds(new ImageFindings(doubtful: '0197112233', nudity: 80));
    $author = $this->asUser();
    $id = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'dish'])->json('id');
    expect(Storage::disk('public')->allFiles())->toBe([]);

    $this->asGuest();
    $this->asStaff('finance');
    $this->getJson('/v1/team/moderation')->assertForbidden();
    $this->asStaff('support');
    $item = $this->getJson('/v1/team/moderation')->assertOk()->assertJsonPath('total', 1)->json('data.0');
    expect($item['signals'])->toEqualCanonicalizing(['contact', 'nudity'])->and($item['photo'])->toContain('private-files');

    $this->postJson("/v1/team/moderation/{$item['id']}/decision", ['decision' => 'remove'])->assertUnprocessable();
    $this->postJson("/v1/team/moderation/{$item['id']}/decision", ['decision' => $decision, 'reason' => 'Vu ensemble'])->assertOk();
    $this->postJson("/v1/team/moderation/{$item['id']}/decision", ['decision' => $decision, 'reason' => 'Encore'])->assertConflict();
    $this->asGuest();
    $this->asUser($author);
    $this->getJson("/v1/files/{$id}")->assertJsonPath('state', $state);
    expect(Storage::disk('public')->allFiles())->toHaveCount($state === 'published' ? 3 : 0);
})->with([['accept', 'published'], ['remove', 'refused']]);

it('repère la photo d’une autre personne, même allégée', function (): void {
    $this->asUser();
    $this->postJson('/v1/files', ['file' => photo(7), 'purpose' => 'dish'])->assertCreated();
    // La même personne peut reprendre sa photo
    $again = $this->postJson('/v1/files', ['file' => photo(7), 'purpose' => 'dish'])->json('id');
    $this->getJson("/v1/files/{$again}")->assertJsonPath('state', 'published');

    $this->asUser();
    $other = $this->postJson('/v1/files', ['file' => photo(8), 'purpose' => 'dish'])->json('id');
    $this->getJson("/v1/files/{$other}")->assertJsonPath('state', 'published');
    $small = UploadedFile::fake()->createWithContent('copie.webp', app(Images::class)->size(app(Images::class)->clean(photo(7)->getContent()), 'medium'));
    $copy = $this->postJson('/v1/files', ['file' => $small, 'purpose' => 'dish'])->json('id');
    $this->getJson("/v1/files/{$copy}")->assertJsonPath('state', 'held');
});

it('garde une pièce chiffrée et jamais publique', function (): void {
    $this->asUser();
    $file = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'identity'])->assertCreated()->assertJsonPath('state', 'published')->json();
    $stored = Storage::disk('local')->get("photos/{$file['id']}/private.webp");
    expect(@getimagesizefromstring($stored))->toBeFalse()->and(Storage::disk('public')->allFiles())->toBe([]);
    $content = $this->get(strstr($file['preview'], '/v1/'))->assertOk()->getContent();
    expect(getimagesizefromstring($content)[0])->toBe(1200);
});

it('refuse ce qui n’est pas une vraie photo', function (UploadedFile $file): void {
    $this->asUser();
    $this->postJson('/v1/files', ['file' => $file, 'purpose' => 'dish'])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['file']]]);
    expect(StoredFile::query()->count())->toBe(0);
})->with([
    'programme renommé' => fn () => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;'),
    'dessin SVG' => fn () => UploadedFile::fake()->createWithContent('photo.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'),
    'trop petite' => fn () => photo(1, 100, 100),
    'trop lourde' => fn () => UploadedFile::fake()->create('photo.jpg', 6000, 'image/jpeg'),
    'coupée' => fn () => UploadedFile::fake()->createWithContent('photo.jpg', substr(photo()->getContent(), 0, 900)),
]);

it('demande l’avis de l’équipe quand l’analyse est en panne', function (): void {
    app()->forgetInstance(ImageAnalysis::class);
    Http::fake(['*' => Http::response('', 500)]);
    app()->bind(ImageAnalysis::class, HttpImageAnalysis::class);
    Queue::fake();
    $this->asUser();
    $id = $this->postJson('/v1/files', ['file' => photo(), 'purpose' => 'dish'])->json('id');
    $job = new CheckPhoto($id);
    expect(fn () => app()->call([$job, 'handle']))->toThrow(RequestException::class);
    $job->failed();
    $this->getJson("/v1/files/{$id}")->assertJsonPath('state', 'held');

    // Le service revient : même tâche, vraie réponse
    Http::swap(new Factory);
    Http::fake(['*' => Http::response(['text' => '', 'doubtful' => '', 'codes' => [], 'nudity' => 2])]);
    $id = $this->postJson('/v1/files', ['file' => photo(3), 'purpose' => 'shop'])->json('id');
    app()->call([new CheckPhoto($id), 'handle']);
    $this->getJson("/v1/files/{$id}")->assertJsonPath('state', 'published');
});

it('publie tout de suite la photo d’un plat modèle', function (): void {
    $this->asStaff('support');
    $this->postJson('/v1/team/files', ['file' => photo()])->assertForbidden();
    $this->asStaff('catalog');
    $this->postJson('/v1/team/files', ['file' => photo()])->assertCreated()->assertJsonPath('state', 'published');
});
