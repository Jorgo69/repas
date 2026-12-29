<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:27
 *
 * @ Description: Données d'essai du poste, toutes inventées. Refuse de tourner en ligne.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:14
 */

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

final class DatabaseSeeder extends Seeder
{
    /** Lance chaque jeu de données dans l'ordre. */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Données d’essai interdites en ligne.');
        }
        $this->call([StartSeeder::class, StaffSeeder::class, DemoSeeder::class]);
    }
}
