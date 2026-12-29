<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Seuls nos deux sites peuvent appeler l'API depuis un navigateur.
 */

declare(strict_types=1);

return [
    'paths' => ['v1/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
    'allowed_origins' => array_values(array_filter([env('WEB_URL'), env('ADMIN_URL')])),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Accept', 'X-Device-Id', 'X-Request-Id', 'Idempotency-Key'],
    'exposed_headers' => ['X-Request-Id', 'Retry-After'],
    'max_age' => 7200,
    'supports_credentials' => true,
];
