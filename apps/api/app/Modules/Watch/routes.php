<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Adresses de la veille technique.
 */

declare(strict_types=1);

use App\Modules\Watch\Controllers\SystemController;
use App\Shared\Http\Middleware\IdentifyCall;
use Illuminate\Support\Facades\Route;

Route::get('team/system', [SystemController::class, 'index'])->middleware(['auth:staff', 'role'])->name('team.system.index');
// Un service extérieur n'a pas nos identifiants d'appel
Route::get('health/system', [SystemController::class, 'health'])->withoutMiddleware(IdentifyCall::class)->middleware('throttle:public')->name('health.system');
