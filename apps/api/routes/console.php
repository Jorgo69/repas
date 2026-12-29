<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Tâches lancées à heure fixe.
 */

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Chiffres de Horizon : longueur des files et durée des tâches
Schedule::command('horizon:snapshot')->everyFiveMinutes();
