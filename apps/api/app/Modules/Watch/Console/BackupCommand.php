<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Sauvegarde la base maintenant.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Console;

use App\Modules\Watch\Services\Backups;
use Illuminate\Console\Command;

final class BackupCommand extends Command
{
    protected $signature = 'sauvegarde:faire {--essai : restaure ensuite la copie dans une base provisoire}';

    protected $description = 'Sauvegarde la base, chiffrée';

    /** Fait la copie, et prouve au besoin qu'elle se restaure. */
    public function handle(Backups $backups): int
    {
        $this->info('Copie : '.$backups->run());
        if ($this->option('essai')) {
            $this->info('Restaurée et contrôlée : '.$backups->try());
        }

        return self::SUCCESS;
    }
}
