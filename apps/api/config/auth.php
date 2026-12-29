<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Deux sortes de sessions : les personnes et l'équipe. Voir les modules Identité et Équipe.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

declare(strict_types=1);

return [
    'defaults' => ['guard' => 'user', 'passwords' => null],
    'guards' => [
        'user' => ['driver' => 'user-session'],
        'staff' => ['driver' => 'staff-session'],
    ],
    'providers' => [],
];
