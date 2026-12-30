<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Adresses des photos, des signalements et du contrôle des contenus.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

declare(strict_types=1);

use App\Modules\Content\Controllers\FileController;
use App\Modules\Content\Controllers\ModerationController;
use App\Modules\Content\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:report')->name('reports.store');
Route::get('private-files/{id}/{size}', [FileController::class, 'image'])->whereUuid('id')->whereIn('size', ['small', 'medium', 'large', 'private'])->middleware(['throttle:public', 'signed:relative'])->name('files.private');
Route::middleware('auth:user')->group(function (): void {
    Route::post('files', [FileController::class, 'store'])->middleware('throttle:upload')->name('files.store');
    Route::get('files/{id}', [FileController::class, 'show'])->whereUuid('id')->name('files.show');
});
Route::prefix('team')->name('team.')->middleware('auth:staff')->group(function (): void {
    Route::post('files', [FileController::class, 'storeForTeam'])->middleware('role:catalog')->name('files.store');
    Route::post('proofs', [FileController::class, 'storeProof'])->middleware('role:finance')->name('proofs.store');
    Route::controller(ModerationController::class)->group(function (): void {
        Route::middleware('role:support')->group(function (): void {
            Route::get('moderation', 'index')->name('moderation.index');
            Route::post('moderation/{id}/decision', 'decide')->whereUuid('id')->name('moderation.decide');
        });
        Route::middleware('role:admin')->group(function (): void {
            Route::get('blocked-terms', 'terms')->name('blocked-terms.index');
            Route::post('blocked-terms', 'addTerm')->name('blocked-terms.store');
            Route::patch('blocked-terms/{id}', 'updateTerm')->whereUuid('id')->name('blocked-terms.update');
            Route::post('blocked-terms/test', 'testText')->name('blocked-terms.test');
        });
    });
});
