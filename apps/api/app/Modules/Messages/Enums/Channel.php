<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Les moyens de joindre une personne. WhatsApp viendra plus tard.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Enums;

enum Channel: string
{
    case Email = 'email';
    case Sms = 'sms';
}
