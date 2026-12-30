<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Adresses de l'espace vendeuse et de la validation des comptes.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

use App\Modules\Shops\Controllers\MyShopController;
use App\Modules\Shops\Controllers\MyShopLandmarkController;
use App\Modules\Shops\Controllers\TeamShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->controller(MyShopController::class)->group(function (): void {
    Route::get('/', 'show')->name('show');
    Route::post('/', 'store')->name('store');
    Route::patch('/', 'update')->name('update');
    Route::post('identity', 'identity')->middleware('throttle:upload')->name('identity');
    Route::post('payout-accounts', 'addPayoutAccount')->middleware('throttle:payout-account')->name('payout-accounts.store');
    Route::get('delivery-prices', 'deliveryPrices')->name('delivery-prices.show');
    Route::put('delivery-prices', 'setDeliveryPrices')->name('delivery-prices.update');
    Route::delete('delivery-prices', 'resetDeliveryPrices')->name('delivery-prices.destroy');
    Route::get('landmark-requests', [MyShopLandmarkController::class, 'index'])->name('landmark-requests.index');
    Route::post('landmark-requests', [MyShopLandmarkController::class, 'store'])->name('landmark-requests.store');
});
Route::prefix('team')->name('team.')->middleware('auth:staff')->controller(TeamShopController::class)->group(function (): void {
    Route::middleware('role:verification')->group(function (): void {
        Route::get('shop-reviews', 'reviews')->name('shop-reviews.index');
        Route::get('shop-reviews/{id}/document', 'document')->whereUuid('id')->name('shop-reviews.document');
        Route::post('shop-reviews/{id}/decision', 'decide')->whereUuid('id')->name('shop-reviews.decide');
    });
    Route::get('shops', 'index')->middleware('role:verification,support')->name('shops.index');
    Route::middleware('role:admin')->group(function (): void {
        Route::get('shops/{id}/impact', 'impact')->whereUuid('id')->name('shops.impact');
        Route::post('shops/{id}/suspend', 'suspend')->whereUuid('id')->name('shops.suspend');
        Route::post('shops/{id}/restore', 'restore')->whereUuid('id')->name('shops.restore');
    });
});
