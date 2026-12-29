<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Règles vérifiées par la base : une valeur hors de la liste ou hors des limites est refusée, quel que soit le code.
 */

declare(strict_types=1);

namespace App\Shared\Database;

use BackedEnum;
use Illuminate\Support\Facades\DB;

final class Check
{
    /**
     * Limite une colonne aux valeurs d'une liste.
     *
     * @param  class-string<BackedEnum>|list<string>  $values
     */
    public static function in(string $table, string $column, string|array $values): void
    {
        $list = is_string($values) ? array_map(static fn (BackedEnum $case) => (string) $case->value, $values::cases()) : $values;
        self::that($table, "{$column}_known", "{$column} IN ('".implode("','", $list)."')");
    }

    /** Ajoute une condition libre, écrite en SQL. */
    public static function that(string $table, string $name, string $condition): void
    {
        DB::connection()->getPdo()->exec("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$name} CHECK ({$condition})");
    }
}
