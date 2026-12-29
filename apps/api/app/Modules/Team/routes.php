<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Adresses du back-office communes à toute l'équipe et à l'administrateur.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

use App\Modules\Team\Controllers\AdministrationController;
use App\Modules\Team\Controllers\TeamSessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('team')->name('team.')->group(function (): void {
    Route::post('sessions', [TeamSessionController::class, 'store'])->middleware('throttle:team-login')->name('sessions.store');
    Route::middleware('auth:staff')->group(function (): void {
        Route::get('me', [TeamSessionController::class, 'show'])->name('me');
        Route::get('todo', [TeamSessionController::class, 'todo'])->name('todo');
        Route::delete('sessions/current', [TeamSessionController::class, 'destroy'])->name('sessions.destroy');
        Route::middleware('role:admin')->controller(AdministrationController::class)->group(function (): void {
            Route::get('settings', 'settings')->name('settings.index');
            Route::post('settings', 'changeSetting')->name('settings.store');
            Route::get('staff', 'staff')->name('staff.index');
            Route::post('staff', 'addStaff')->name('staff.store');
            Route::patch('staff/{id}', 'updateStaff')->whereUuid('id')->name('staff.update');
            Route::get('audit-logs', 'auditLogs')->name('audit-logs.index');
        });
    });
});
