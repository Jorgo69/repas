<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Problèmes qu'un client peut signaler.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Enums;

enum ClaimType: string
{
    case NotReceived = 'not_received';
    case Missing = 'missing';
    case Different = 'different';
    case BadQuality = 'bad_quality';
    case FoodPoisoning = 'food_poisoning';
}
