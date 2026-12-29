<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Branche un module : ses routes et ses tables. Chaque module n'a qu'à étendre cette classe.
 */

declare(strict_types=1);

namespace App\Shared\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Charge routes.php et les migrations du dossier du module. */
    public function boot(): void
    {
        $folder = dirname((string) (new ReflectionClass($this))->getFileName(), 2);
        $this->loadMigrationsFrom($folder.'/Database/Migrations');
        if (is_file($folder.'/routes.php')) {
            Route::prefix('v1')->middleware('api')->group($folder.'/routes.php');
        }
    }
}
