<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Prouve que les tâches de fond avancent.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Jobs;

use App\Modules\Watch\Services\Checks;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class Heartbeat implements ShouldQueue
{
    use Queueable;

    /** Une fois passée par la file, la file marche. */
    public function handle(Checks $checks): void
    {
        $checks->record('queue', true);
    }
}
