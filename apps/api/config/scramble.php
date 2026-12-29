<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:22
 *
 * @ Description: Description de l'API, lue par Orval pour écrire les appels des écrans.
 */

declare(strict_types=1);

return [
    'api_path' => 'v1',
    'api_domain' => null,
    'export_path' => '../../packages/contracts/openapi.json',
    'info' => ['version' => '1', 'description' => 'API de la plateforme.'],
    'servers' => ['API' => 'v1'],
    'middleware' => ['web', 'Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess'],
    'extensions' => [],
];
