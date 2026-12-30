<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Sauvegarde la base, chiffrée, et prouve qu'elle se restaure. Ne remplace jamais une base existante.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class Backups
{
    private const FOLDER = 'base';

    public function __construct(private readonly Checks $checks) {}

    /** Copie toute la base, la chiffre, la range, puis enlève les vieilles copies. */
    public function run(): string
    {
        return $this->noted('backup', function (): string {
            $file = (string) tempnam(sys_get_temp_dir(), 'copie');
            try {
                $this->shell('pg_dump --format=custom --no-owner --no-privileges "$PGDATABASE" | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass env:BACKUP_KEY -out "$FICHIER"', ['FICHIER' => $file]);
                $name = self::FOLDER.'/'.now()->format('Y-m-d-Hi').'.dump.enc';
                $stream = fopen($file, 'rb');
                if ($stream === false || ! $this->disk()->writeStream($name, $stream)) {
                    throw new RuntimeException('La copie n’a pas pu être rangée.');
                }
            } finally {
                @unlink($file);
            }
            $this->prune();

            return $name;
        });
    }

    /** Restaure la dernière copie dans une base provisoire, la contrôle, puis l'efface. */
    public function try(): string
    {
        return $this->noted('restore', function (): string {
            $name = $this->latest() ?? throw new RuntimeException('Aucune copie à essayer.');
            $database = 'essai_restauration_'.now()->format('YmdHis').'_'.random_int(100, 999);
            try {
                $this->restore($name, $database);
                $ask = fn (string $sql): int => (int) trim($this->shell('psql --no-psqlrc --tuples-only --no-align --dbname="$CIBLE" --command="$REQUETE"', ['CIBLE' => $database, 'REQUETE' => $sql]));
                // Toutes les tables sont là, et l'argent tombe juste
                if ($ask('select count(*) from migrations') === 0 || $ask('select coalesce(sum(amount), 0) from money_lines') !== 0) {
                    throw new RuntimeException("La copie {$name} est incomplète.");
                }
            } finally {
                $this->shell('dropdb --if-exists "$CIBLE"', ['CIBLE' => $database]);
            }

            return $name;
        });
    }

    /** Restaure une copie dans une base neuve. Une base qui existe déjà est refusée : rien ne s'écrase. */
    public function restore(string $name, string $database): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'copie');
        try {
            $source = $this->disk()->readStream($name) ?? throw new RuntimeException("Copie introuvable : {$name}");
            file_put_contents($file, $source);
            $this->shell('createdb "$CIBLE"', ['CIBLE' => $database]);
            $this->shell('openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass env:BACKUP_KEY -in "$FICHIER" | pg_restore --no-owner --no-privileges --exit-on-error --dbname="$CIBLE"', ['FICHIER' => $file, 'CIBLE' => $database]);
        } finally {
            @unlink($file);
        }
    }

    /** Copie la plus récente. */
    public function latest(): ?string
    {
        $files = $this->disk()->files(self::FOLDER);
        sort($files);

        return array_last($files);
    }

    /** Garde tout pendant deux jours, puis la dernière de chaque jour pendant un mois. */
    private function prune(): void
    {
        $files = $this->disk()->files(self::FOLDER);
        rsort($files);
        $days = [];
        foreach ($files as $file) {
            $day = substr(basename($file), 0, 10);
            $isRecent = $day >= now()->subDays(2)->toDateString();
            if (! $isRecent && (isset($days[$day]) || $day < now()->subDays(30)->toDateString())) {
                $this->disk()->delete($file);
            }
            $days[$day] = true;
        }
    }

    /**
     * Lance une commande ; les valeurs passent par l'environnement, jamais dans le texte.
     *
     * @param  array<string, string>  $values
     */
    private function shell(string $command, array $values): string
    {
        $key = (string) config('watch.backup_key');
        if ($key === '') {
            throw new RuntimeException('BACKUP_KEY manque : pas de sauvegarde sans chiffrement.');
        }
        $base = DB::connection()->getConfig();
        $result = Process::timeout(900)->env(['PGHOST' => $base['host'], 'PGPORT' => (string) $base['port'], 'PGUSER' => $base['username'], 'PGPASSWORD' => $base['password'], 'PGDATABASE' => $base['database'], 'BACKUP_KEY' => $key, ...$values])->run(['bash', '-o', 'pipefail', '-c', $command]);

        return $result->successful() ? $result->output() : throw new RuntimeException('Sauvegarde : '.trim($result->errorOutput()));
    }

    /**
     * Note la réussite ou l'échec, puis laisse monter l'erreur.
     *
     * @param  callable(): string  $work
     */
    private function noted(string $check, callable $work): string
    {
        try {
            $name = $work();
        } catch (Throwable $problem) {
            $this->checks->record($check, false, $problem->getMessage());
            throw $problem;
        }
        $this->checks->record($check, true, $name);

        return $name;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('backups');
    }
}
