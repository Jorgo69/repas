<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Adresses de la fidélité.
 */

declare(strict_types=1);

use App\Modules\Loyalty\Controllers\FollowController;
use App\Modules\Loyalty\Controllers\WaitingListController;
use Illuminate\Support\Facades\Route;

Route::controller(FollowController::class)->group(function (): void {
    Route::post('shops/{slug}/followers', 'store')->middleware('throttle:follow')->name('shops.followers.store');
    Route::post('follows/confirm', 'confirm')->middleware('throttle:public')->name('follows.confirm');
    Route::post('follows/stop', 'stop')->middleware('throttle:public')->name('follows.stop');
    Route::get('my-shop/followers', 'count')->middleware('auth:user')->name('my-shop.followers.count');
});
Route::post('sale-dishes/{id}/waiting-list', [WaitingListController::class, 'store'])->whereUuid('id')->middleware('throttle:follow')->name('sale-dishes.waiting-list');
