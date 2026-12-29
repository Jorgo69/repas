<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Adresses de la connexion.
 */

declare(strict_types=1);

use App\Modules\Identity\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::post('login-codes', [SessionController::class, 'code'])->middleware('throttle:login-code')->name('login-codes.store');
Route::post('sessions', [SessionController::class, 'store'])->middleware('throttle:public')->name('sessions.store');
Route::middleware('auth:user')->group(function (): void {
    Route::get('me', [SessionController::class, 'show'])->name('me.show');
    Route::patch('me', [SessionController::class, 'update'])->name('me.update');
    Route::delete('sessions/current', [SessionController::class, 'destroy'])->name('sessions.destroy');
});
