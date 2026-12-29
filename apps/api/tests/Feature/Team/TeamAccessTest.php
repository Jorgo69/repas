<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:21
 *
 * @ Description: Back-office : connexion en deux temps, rôles, membres, réglages et traces.
 */

declare(strict_types=1);

use App\Modules\Team\Models\StaffMember;
use App\Shared\Settings\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

it('demande le mot de passe, donne le secret, puis exige le code', function (): void {
    $this->artisan('team:create-admin', ['email' => 'awa@wadu.test', 'name' => 'Awa'])->expectsQuestion('Mot de passe, 12 caractères au moins', 'un-mot-de-passe-long')->assertSuccessful();
    $login = ['email' => 'awa@wadu.test', 'password' => 'un-mot-de-passe-long'];

    $secret = $this->postJson('/v1/team/sessions', $login)->assertOk()->assertJsonPath('step', 'setup')->json('secret');
    $code = (new Google2FA)->getCurrentOtp($secret);
    $cookie = $this->postJson('/v1/team/sessions', [...$login, 'code' => $code])->assertOk()->assertJsonPath('step', 'open')->getCookie('team_session', false);
    $this->withUnencryptedCookie('team_session', $cookie->getValue())->withCredentials();
    $this->getJson('/v1/team/me')->assertOk()->assertJsonPath('roles', ['admin']);

    // Le secret n'est plus jamais montré, et un code ne sert pas deux fois
    $this->postJson('/v1/team/sessions', $login)->assertJsonPath('step', 'code')->assertJsonPath('secret', null);
    $this->postJson('/v1/team/sessions', [...$login, 'code' => $code])->assertUnauthorized();
    $this->deleteJson('/v1/team/sessions/current')->assertOk();
    $this->getJson('/v1/team/me')->assertUnauthorized();
});

it('répond la même chose pour un compte inconnu et un mot de passe faux', function (): void {
    $this->asStaff('admin');
    $known = StaffMember::query()->value('email');
    $a = $this->postJson('/v1/team/sessions', ['email' => $known, 'password' => 'faux'])->assertUnauthorized()->json('error.message');
    $b = $this->postJson('/v1/team/sessions', ['email' => 'inconnu@wadu.test', 'password' => 'faux'])->assertUnauthorized()->json('error.message');
    expect($a)->toBe($b);
});

it('réserve les réglages à l’administrateur', function (): void {
    $this->getJson('/v1/team/settings')->assertUnauthorized();
    $this->asStaff('support', 'finance');
    $this->getJson('/v1/team/settings')->assertForbidden()->assertJsonPath('error.code', 'role_required');
    // Une session du site n'ouvre pas le back-office
    $this->asGuest();
    $this->asUser();
    $this->getJson('/v1/team/me')->assertUnauthorized();
});

it('change la commission et garde l’ancienne valeur visible', function (): void {
    $this->asStaff('admin');
    $this->postJson('/v1/team/settings', ['key' => 'commission_rate_bp', 'value' => 800, 'reason' => 'Lancement'])->assertCreated();
    $this->travel(1)->minutes();
    $this->postJson('/v1/team/settings', ['key' => 'commission_rate_bp', 'value' => 500, 'reason' => 'Promotion'])->assertCreated();

    $setting = collect($this->getJson('/v1/team/settings')->assertOk()->json('data'))->firstWhere('key', 'commission_rate_bp');
    expect($setting['value'])->toBe('500')->and(array_column($setting['history'], 'value'))->toBe(['500', '800'])->and($setting['history'][0]['by'])->toBe('Awa');
    expect(DB::table('audit_logs')->where('action', 'setting.changed')->count())->toBe(2);
});

it('applique un réglage futur seulement à sa date', function (): void {
    $this->asStaff('admin');
    $this->postJson('/v1/team/settings', ['key' => 'commission_rate_bp', 'value' => 200, 'from' => now()->addDay()->toIso8601String(), 'reason' => 'Demain'])->assertCreated();
    expect(app(Settings::class)->int('commission_rate_bp'))->toBe(1000);
    $this->travel(25)->hours();
    app()->forgetScopedInstances();
    expect(app(Settings::class)->int('commission_rate_bp'))->toBe(200);
});

it('refuse une valeur absurde ou une date passée', function (array $data): void {
    $this->asStaff('admin');
    $this->postJson('/v1/team/settings', ['reason' => 'Essai', ...$data])->assertStatus(422);
})->with([[['key' => 'commission_rate_bp', 'value' => 9000]], [['key' => 'commission_rate_bp', 'value' => 'dix']], [['key' => 'commission_rate_bp', 'value' => 5, 'from' => '2020-01-01']]]);

it('gère les membres, sans jamais perdre le dernier administrateur', function (): void {
    $me = $this->asStaff('admin');
    $id = $this->postJson('/v1/team/staff', ['name' => 'Rose', 'email' => 'rose@wadu.test', 'password' => 'encore-un-mot-long', 'roles' => ['finance']])->assertCreated()->json('id');
    $this->patchJson("/v1/team/staff/{$id}", ['roles' => ['support'], 'status' => 'disabled'])->assertOk()->assertJsonPath('roles', ['support'])->assertJsonPath('status', 'disabled');
    $this->patchJson("/v1/team/staff/{$me->id}", ['roles' => ['support']])->assertConflict();
    expect($me->refresh()->roles())->toBe(['admin']);
    $this->getJson('/v1/team/staff')->assertOk()->assertJsonCount(2, 'data');
});

it('interdit d’effacer une trace, même dans la base', function (): void {
    $this->asStaff('admin');
    $this->postJson('/v1/team/settings', ['key' => 'app_name', 'value' => 'Autre', 'reason' => 'Nouveau nom']);
    $this->getJson('/v1/team/audit-logs')->assertOk()->assertJsonPath('data.0.action', 'setting.changed');
    DB::table('audit_logs')->delete();
})->throws(QueryException::class, 'ajout seul');
