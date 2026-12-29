<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Contrôle de santé : tout va bien, puis panne de la base.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('répond ok quand la base et Redis répondent', function (): void {
    $this->getJson('/v1/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'services' => ['database' => 'ok', 'redis' => 'ok']]);
});

it('répond 503 sans détail quand la base est en panne', function (): void {
    DB::shouldReceive('select')->andThrow(new RuntimeException('mot de passe refusé'));

    $this->getJson('/v1/health')->assertStatus(503)
        ->assertJsonPath('services.database', 'panne')
        ->assertDontSee('mot de passe');
});

it('répond en JSON pour une adresse inconnue', function (): void {
    $this->get('/nimporte-quoi')->assertNotFound()->assertHeader('Content-Type', 'application/json');
});
