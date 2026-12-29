<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Raison d'une vérification. Le score classe la file : le plus grave d'abord.
 */

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum Signal: string
{
    case Nudity = 'nudity';
    case Contact = 'contact';
    case ContactAttempts = 'contact_attempts';
    case Duplicate = 'duplicate';
    case Reported = 'reported';
    case Word = 'word';
    case WordNoted = 'word_noted';
    case AnalysisFailed = 'analysis_failed';

    /** De 0 à 100. */
    public function score(): int
    {
        return match ($this) {
            self::Nudity => 95,
            self::Contact => 85,
            self::Reported => 80,
            self::ContactAttempts => 75,
            self::Duplicate => 70,
            self::Word => 60,
            self::AnalysisFailed => 40,
            self::WordNoted => 20,
        };
    }
}
