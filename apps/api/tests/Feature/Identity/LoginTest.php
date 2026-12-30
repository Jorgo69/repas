<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:21
 *
 * @ Description: Connexion par code : email, SMS, erreurs, limites et sortie.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 14:30
 */

declare(strict_types=1);

use App\Modules\Messages\Mail\PlainMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Remplace le code envoyé par un code connu. */
function knownCode(): void
{
    DB::table('login_codes')->whereNull('used_at')->update(['code_hash' => Hash::make('482716')]);
}

it('crée le compte au premier code et rend le nom', function (): void {
    Mail::fake();
    $this->postJson('/v1/login-codes', ['contact' => ' Afi@Exemple.BJ '])->assertStatus(202);
    Mail::assertSent(PlainMail::class, 'afi@exemple.bj');
    knownCode();

    $response = $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'])->assertCreated()->assertJsonPath('email', 'afi@exemple.bj')->assertJsonMissingPath('token');
    $cookie = $response->getCookie('session', false);
    expect($cookie->isHttpOnly())->toBeTrue();
    $this->withUnencryptedCookie('session', $cookie->getValue())->withCredentials();
    $this->patchJson('/v1/me', ['name' => 'Afi'])->assertOk()->assertJsonPath('name', 'Afi');

    $this->deleteJson('/v1/sessions/current')->assertOk();
    $this->getJson('/v1/me')->assertUnauthorized();
});

it('envoie un SMS à un numéro écrit à la béninoise et retrouve le même compte', function (): void {
    foreach (['01 97 00 00 00', '+229 0197000000'] as $contact) {
        $this->postJson('/v1/login-codes', ['contact' => $contact])->assertStatus(202);
        knownCode();
        $this->postJson('/v1/sessions', ['contact' => $contact, 'code' => '482716'])->assertCreated();
    }
    expect(DB::table('users')->pluck('phone')->all())->toBe(['+2290197000000'])
        ->and(DB::table('messages_sent')->where('channel', 'sms')->where('status', 'sent')->count())->toBe(2);
});

it('refuse un contact qui n’existe pas', function (string $contact): void {
    $this->postJson('/v1/login-codes', ['contact' => $contact])->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['contact']]]);
})->with(['0197', 'afi@', 'bonjour', '0197abc000', 'abc0197000000', '0197000000 ext 5', '٠١٩٧٠٠٠٠٠٠']);

it('n’accepte que les numéros du Bénin, et n’envoie rien ailleurs', function (string $contact): void {
    $this->postJson('/v1/login-codes', ['contact' => $contact])->assertStatus(422)->assertJsonPath('error.fields.contact', fn (mixed $said): bool => str_contains(json_encode($said, JSON_UNESCAPED_UNICODE), 'numéro du Bénin'));
    expect(DB::table('messages_sent')->count())->toBe(0);
})->with(['+33612345678', '+22890112233']);

it('bloque le code après cinq essais, même avec le bon', function (): void {
    $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj']);
    knownCode();
    foreach (range(1, 5) as $i) {
        $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '000000'])->assertStatus(422)->assertJsonPath('error.code', 'wrong_code');
    }
    $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'])->assertStatus(422);
});

it('n’accepte un code ni deux fois, ni après dix minutes', function (): void {
    $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj']);
    knownCode();
    $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'])->assertCreated();
    $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'])->assertStatus(422);

    $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj']);
    knownCode();
    $this->travel(11)->minutes();
    $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'])->assertStatus(422);
});

it('limite les demandes de code par contact', function (): void {
    foreach (range(1, 3) as $i) {
        $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj'])->assertStatus(202);
    }
    $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj'], ['X-Device-Id' => (string) Str::uuid7()])
        ->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('error.code', 'slow_down');
});

it('rejoue la connexion avec son cookie quand le réseau coupe', function (): void {
    $this->postJson('/v1/login-codes', ['contact' => 'afi@exemple.bj']);
    knownCode();
    $key = ['Idempotency-Key' => (string) Str::uuid7()];
    $first = $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'], $key)->assertCreated();
    $second = $this->postJson('/v1/sessions', ['contact' => 'afi@exemple.bj', 'code' => '482716'], $key)->assertCreated();
    expect($second->getCookie('session', false)->getValue())->toBe($first->getCookie('session', false)->getValue());
});

it('ferme la porte à un compte fermé', function (): void {
    $user = $this->asUser();
    $this->getJson('/v1/me')->assertOk();
    $user->update(['status' => 'closed']);
    $this->getJson('/v1/me')->assertUnauthorized();
});
