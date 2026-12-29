<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Adresses des lieux.
 */

declare(strict_types=1);

use App\Modules\Places\Controllers\PlaceController;
use App\Modules\Places\Controllers\TeamPlaceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:public')->group(function (): void {
    Route::get('config', [PlaceController::class, 'config'])->name('config');
    Route::get('landmarks', [PlaceController::class, 'landmarks'])->name('landmarks.index');
});
Route::prefix('team')->name('team.')->middleware(['auth:staff', 'role:admin'])->controller(TeamPlaceController::class)->group(function (): void {
    Route::get('cities', 'cities')->name('cities.index');
    Route::post('cities', 'addCity')->name('cities.store');
    Route::patch('cities/{id}', 'updateCity')->whereUuid('id')->name('cities.update');
    Route::put('cities/{id}/delivery-tiers', 'setTiers')->whereUuid('id')->name('cities.tiers');
    Route::get('landmarks', 'landmarks')->name('landmarks.index');
    Route::post('landmarks', 'addLandmark')->name('landmarks.store');
    Route::patch('landmarks/{id}', 'updateLandmark')->whereUuid('id')->name('landmarks.update');
});
