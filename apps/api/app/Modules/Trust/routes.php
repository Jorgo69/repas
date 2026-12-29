<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Adresses des réclamations, de l'aide et des avis.
 */

declare(strict_types=1);

use App\Modules\Trust\Controllers\HelpController;
use App\Modules\Trust\Controllers\ShopTrustController;
use App\Modules\Trust\Controllers\TeamClaimController;
use App\Modules\Trust\Controllers\TrackingTrustController;
use Illuminate\Support\Facades\Route;

Route::prefix('tracking/{token}')->name('tracking.')->controller(TrackingTrustController::class)->group(function (): void {
    Route::post('photos', 'photo')->middleware('throttle:upload')->name('photos.store');
    Route::post('claims', 'claim')->middleware('throttle:help')->name('claims.store');
    Route::post('rating', 'rate')->middleware('throttle:public')->name('rating.store');
});
Route::get('help', [HelpController::class, 'show'])->middleware('throttle:public')->name('help.show');
Route::post('help-requests', [HelpController::class, 'store'])->middleware('throttle:help')->name('help.store');
Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->controller(ShopTrustController::class)->group(function (): void {
    Route::get('claims', 'claims')->name('claims.index');
    Route::post('claims/{id}/answer', 'answer')->whereUuid('id')->name('claims.answer');
    Route::get('ratings', 'ratings')->name('ratings.index');
    Route::post('ratings/{id}/reply', 'reply')->whereUuid('id')->name('ratings.reply');
});
Route::prefix('team')->name('team.')->middleware(['auth:staff', 'role:support'])->group(function (): void {
    Route::get('claims', [TeamClaimController::class, 'index'])->name('claims.index');
    Route::post('claims/{id}/decision', [TeamClaimController::class, 'decide'])->whereUuid('id')->name('claims.decide');
    Route::get('help-requests', [HelpController::class, 'index'])->name('help.index');
    Route::post('help-requests/{id}/answer', [HelpController::class, 'answer'])->whereUuid('id')->name('help.answer');
});
