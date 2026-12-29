<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:21
 *
 * @ Description: Les trois identifiants : obligatoires, rendus dans la réponse, et « une seule fois » (décision 19).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Une action d'essai qui compte ses passages dans la base
    Route::middleware('api')->post('v1/essai', function () {
        DB::table('users')->insert(['id' => (string) Str::uuid7(), 'email' => Str::random(6).'@wadu.test', 'status' => 'active']);
        abort_if(request('panne') === true, 500);
        throw_if(request('refus') === true, new ApiException(ErrorCode::WrongStep));

        return response()->json(['numero' => DB::table('users')->count()], 201);
    });
});

it('refuse un appel sans identifiant', function (string $header, string $code): void {
    $this->postJson('/v1/essai', [], [$header => ''])->assertStatus(400)->assertJsonPath('error.code', $code);
    $this->postJson('/v1/essai', [], [$header => 'abc'])->assertStatus(400)->assertJsonPath('error.code', $code);
    expect(DB::table('users')->count())->toBe(0);
})->with([['X-Device-Id', 'missing_device_id'], ['X-Request-Id', 'missing_request_id'], ['Idempotency-Key', 'missing_idempotency_key']]);

it('rend le numéro de l’appel dans la réponse et dans l’erreur', function (): void {
    $id = (string) Str::uuid7();
    $this->getJson('/v1/me', ['X-Request-Id' => $id])->assertUnauthorized()
        ->assertHeader('X-Request-Id', $id)->assertJsonPath('error.request_id', $id)->assertJsonPath('error.code', 'session_expired');
});

it('agit une seule fois pour dix envois de la même action', function (): void {
    $key = (string) Str::uuid7();
    $answers = collect(range(1, 10))->map(fn () => $this->postJson('/v1/essai', ['a' => 1], ['Idempotency-Key' => $key])->assertCreated()->json('numero'));
    expect($answers->unique()->all())->toBe([1])->and(DB::table('users')->count())->toBe(1);
});

it('refuse la même clé pour un autre contenu', function (): void {
    $key = (string) Str::uuid7();
    $this->postJson('/v1/essai', ['a' => 1], ['Idempotency-Key' => $key])->assertCreated();
    $this->postJson('/v1/essai', ['a' => 2], ['Idempotency-Key' => $key])->assertConflict()->assertJsonPath('error.code', 'key_reused');
});

it('ne montre pas la réponse d’un autre appareil', function (): void {
    $key = (string) Str::uuid7();
    $this->postJson('/v1/essai', [], ['Idempotency-Key' => $key])->assertJsonPath('numero', 1);
    $this->postJson('/v1/essai', [], ['Idempotency-Key' => $key, 'X-Device-Id' => (string) Str::uuid7()])->assertJsonPath('numero', 2);
});

it('annule tout en cas de panne, puis laisse réessayer avec la même clé', function (): void {
    $key = (string) Str::uuid7();
    $this->postJson('/v1/essai', ['panne' => true], ['Idempotency-Key' => $key])->assertStatus(500)->assertJsonPath('error.code', 'server_error');
    expect(DB::table('users')->count())->toBe(0);
    $this->postJson('/v1/essai', ['panne' => false], ['Idempotency-Key' => $key])->assertCreated();
});

it('n’écrit rien quand une action est refusée à mi-chemin', function (): void {
    $this->postJson('/v1/essai', ['refus' => true])->assertConflict();
    expect(DB::table('users')->count())->toBe(0);
});

it('coupe un appareil bloqué', function (): void {
    $this->getJson('/v1/me');
    DB::table('devices')->update(['blocked_at' => now()]);
    $this->getJson('/v1/me')->assertStatus(429);
});
