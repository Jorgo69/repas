<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Veille technique : sauvegarde restaurée, ménage, pannes signalées.
 */

declare(strict_types=1);

use App\Modules\Watch\Services\Backups;
use App\Modules\Watch\Services\Checks;
use App\Modules\Watch\Services\Cleaner;
use App\Modules\Watch\Services\SystemWatch;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(StartSeeder::class);
    $this->problems = fn (): array => array_column(app(SystemWatch::class)->problems(), 'key');
    // Tout va bien : l'horloge et les tâches de fond viennent de passer
    $this->beat = function (): void {
        app(Checks::class)->record('scheduler', true);
        app(Checks::class)->record('queue', true);
    };
});

it('sauvegarde la base, chiffrée, et la restaure pour de vrai', function (): void {
    Storage::fake('backups');
    $this->artisan('sauvegarde:faire --essai')->assertSuccessful();
    $file = app(Backups::class)->latest();
    expect($file)->not->toBeNull()->and(substr((string) Storage::disk('backups')->get((string) $file), 0, 8))->toBe('Salted__')
        ->and(DB::table('system_checks')->whereNotNull('ok_at')->pluck('name')->sort()->values()->all())->toBe(['backup', 'restore'])
        // La base provisoire est repartie
        ->and(DB::table('pg_database')->where('datname', 'like', 'essai_restauration_%')->count())->toBe(0);
    // Jamais par-dessus une base qui existe
    $this->artisan('sauvegarde:restaurer', ['base' => 'postgres'])->run();
})->throws(RuntimeException::class, 'already exists');

it('signale une copie illisible ou une clé absente', function (): void {
    Storage::fake('backups');
    config(['watch.backups' => true]);
    Storage::disk('backups')->put('base/2027-01-01-0000.dump.enc', 'abîmée');
    expect(fn () => app(Backups::class)->try())->toThrow(RuntimeException::class);
    config(['watch.backup_key' => '']);
    expect(fn () => app(Backups::class)->run())->toThrow(RuntimeException::class, 'BACKUP_KEY');
    expect(($this->problems)())->toContain('backup', 'restore');
    $this->artisan('sauvegarde:restaurer', ['base' => 'Mauvais Nom'])->assertFailed();
});

it('garde deux jours complets, puis une copie par jour pendant un mois', function (): void {
    Storage::fake('backups');
    $this->travelTo('2027-02-10 12:00:00');
    foreach (['2027-02-10-1145', '2027-02-10-1130', '2027-02-05-2345', '2027-02-05-0800', '2027-01-05-2345'] as $name) {
        Storage::disk('backups')->put("base/{$name}.dump.enc", 'x');
    }
    app(Backups::class)->run();
    expect(array_map(static fn (string $file): string => basename($file, '.dump.enc'), Storage::disk('backups')->files('base')))->toBe(['2027-02-05-2345', '2027-02-10-1130', '2027-02-10-1145', '2027-02-10-1200']);
});

it('voit une horloge arrêtée et prévient chaque administrateur une fois par jour', function (): void {
    $this->asStaff('admin');
    expect(($this->problems)())->toContain('scheduler', 'queue');
    ($this->beat)();
    expect(($this->problems)())->toBe([]);
    $this->getJson('/v1/health/system')->assertOk();
    $this->travel(20)->minutes();
    DB::table('messages_sent')->insert(['id' => (string) Str::uuid7(), 'channel' => 'sms', 'recipient' => '+2290197112233', 'template' => 'order_paid', 'status' => 'failed', 'unique_key' => 'x', 'created_at' => now(), 'updated_at' => now()]);
    app(SystemWatch::class)->tell();
    app(SystemWatch::class)->tell();
    expect(($this->problems)())->toBe(['scheduler', 'queue', 'messages'])->and(DB::table('messages_sent')->where('template', 'system_alert')->count())->toBe(3);
    $this->getJson('/v1/health/system')->assertStatus(503)->assertExactJson(['status' => 'panne']);
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'system')->assertJsonPath('data.0.count', 3);
    $this->getJson('/v1/team/system')->assertOk()->assertJsonPath('data.0.is_ok', false);
    $this->asStaff('finance');
    $this->getJson('/v1/team/system')->assertForbidden();
});

it('enlève ce qui ne sert plus, et rien d’autre', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    Http::fake(['*' => Http::response(['text' => '', 'doubtful' => '', 'codes' => [], 'nudity' => 2])]);
    $shop = shop();
    $this->asUser($shop->user);
    $send = fn (int $seed): string => $this->postJson('/v1/files', ['file' => photo($seed), 'purpose' => 'dish'])->assertCreated()->json('id');
    [$used, $lost] = [$send(3), $send(9)];
    openSale($shop)->dishes->first()->dish->update(['photo_file_id' => $used]);
    app(Cleaner::class)->clean();
    expect(DB::table('files')->whereIn('id', [$used, $lost])->count())->toBe(2);
    $this->travel(3)->days();
    $last = $send(20);
    $done = app(Cleaner::class)->clean();
    expect($done['files'])->toBe(1)->and($done['request_keys'])->toBeGreaterThan(0)->and(DB::table('files')->whereIn('id', [$used, $last])->count())->toBe(2)->and(DB::table('files')->where('id', $lost)->exists())->toBeFalse();
    expect(Storage::disk('public')->exists("photos/{$lost}/small.webp") || Storage::disk('local')->exists("photos/{$lost}/small.webp"))->toBeFalse();
});
