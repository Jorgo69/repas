<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:21
 *
 * @ Description: Point de départ de tous les tests : une application prête, qui envoie nos trois identifiants comme un vrai écran.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:14
 */

declare(strict_types=1);

namespace Tests;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\Sessions;
use App\Modules\Team\Models\StaffMember;
use App\Shared\Http\SessionCookie;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    public string $deviceId;

    /** Un appareil par test, et des compteurs d'appels à zéro. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->deviceId = (string) Str::uuid7();
        Cache::flush();
        // Un test qui oublie de simuler un service extérieur échoue, au lieu de l'appeler
        Http::preventStrayRequests();
    }

    /**
     * Ajoute les identifiants, sauf ceux que le test donne lui-même.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0): TestResponse
    {
        // Chaque appel relit la session, comme en vrai
        Auth::forgetGuards();
        app()->forgetScopedInstances();
        $headers += ['X-Device-Id' => $this->deviceId, 'X-Request-Id' => (string) Str::uuid7(), 'Idempotency-Key' => (string) Str::uuid7()];

        return parent::json($method, $uri, $data, array_filter($headers, static fn ($value) => $value !== ''), $options);
    }

    /** Connecte une personne, créée au besoin. */
    public function asUser(?User $user = null): User
    {
        $user ??= User::query()->create(['name' => 'Afi', 'phone' => '+22901'.random_int(97000000, 97999999), 'status' => 'active']);
        $this->defaultCookies = [];
        $this->withUnencryptedCookie(SessionCookie::USER, app(Sessions::class)->open('user', $user->id))->withCredentials();

        return $user;
    }

    /** Connecte un membre de l'équipe avec ces rôles. */
    public function asStaff(string ...$roles): StaffMember
    {
        $staff = StaffMember::query()->create(['name' => 'Awa', 'email' => Str::random(8).'@wadu.test', 'password' => 'un-mot-de-passe-long', 'status' => 'active']);
        $staff->setRoles(array_values($roles));
        $this->withUnencryptedCookie(SessionCookie::STAFF, app(Sessions::class)->open('staff', $staff->id))->withCredentials();

        return $staff;
    }

    /** Redevient un visiteur. */
    public function asGuest(): void
    {
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
    }
}
