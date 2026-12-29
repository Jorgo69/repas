<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Signaler un contenu public.
 */

declare(strict_types=1);

namespace App\Modules\Content\Commands;

use App\Modules\Content\Enums\SubjectType;
use App\Shared\Bus\Command;

final readonly class ReportContent implements Command
{
    public function __construct(public SubjectType $type, public string $subjectId, public string $deviceId, public ?string $userId, public string $reason, public ?string $comment) {}
}
