<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Restaure une copie dans une base neuve.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Console;

use App\Modules\Watch\Services\Backups;
use Illuminate\Console\Command;

final class RestoreCommand extends Command
{
    protected $signature = 'sauvegarde:restaurer {base : nom de la base neuve à créer} {--copie= : copie voulue ; la dernière sinon}';

    protected $description = 'Restaure une sauvegarde dans une base neuve, sans toucher à l’actuelle';

    /** La bascule vers cette base se fait ensuite à la main, dans les réglages. */
    public function handle(Backups $backups): int
    {
        $name = $this->option('copie') ?: $backups->latest();
        if ($name === null || preg_match('/^[a-z][a-z0-9_]{2,50}$/', (string) $this->argument('base')) !== 1) {
            $this->error($name === null ? 'Aucune copie.' : 'Nom de base : lettres minuscules, chiffres et _.');

            return self::FAILURE;
        }
        $backups->restore($name, (string) $this->argument('base'));
        $this->info("{$name} est restaurée dans {$this->argument('base')}. Mettez ce nom dans DB_DATABASE pour l’utiliser.");

        return self::SUCCESS;
    }
}
