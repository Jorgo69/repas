<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Interdit dans la base elle-même de modifier ou d'effacer une ligne : argent, traces, historique.
 */

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Support\Facades\DB;

final class AppendOnly
{
    /** Pose le verrou sur une table, à appeler dans sa migration. */
    public static function on(string $table): void
    {
        // Le nom vient de nos migrations, jamais d'une personne
        DB::connection()->getPdo()->exec(<<<SQL
            CREATE OR REPLACE FUNCTION forbid_change() RETURNS trigger LANGUAGE plpgsql AS \$\$
            BEGIN RAISE EXCEPTION 'La table % est en ajout seul', TG_TABLE_NAME; END \$\$;
            CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION forbid_change();
            SQL);
    }
}
