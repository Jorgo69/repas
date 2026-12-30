<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Adresses des ventes.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

declare(strict_types=1);

use App\Modules\Sales\Controllers\PlanController;
use App\Modules\Sales\Controllers\PublicSaleController;
use App\Modules\Sales\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:public')->controller(PublicSaleController::class)->group(function (): void {
    Route::post('search', 'search')->name('search');
    Route::get('showcase', 'showcase')->name('showcase');
    Route::get('sales/{slug}', 'show')->name('sales.show');
    Route::get('sales/{slug}/image/{format}', 'image')->whereIn('format', ['status', 'link'])->name('sales.image');
    Route::get('shops/{slug}', 'shop')->name('shops.show');
    Route::post('delivery-quotes', 'quote')->name('delivery-quotes.store');
});
Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->group(function (): void {
    Route::controller(PlanController::class)->prefix('weekly-plans')->name('weekly-plans.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('{id}', 'update')->whereUuid('id')->name('update');
        Route::post('{id}/skips', 'skip')->whereUuid('id')->name('skip');
        Route::delete('{id}/skips/{week}', 'unskip')->whereUuid('id')->where('week', '\d{4}-\d{2}-\d{2}')->name('unskip');
        Route::post('{id}/pause', 'pause')->whereUuid('id')->name('pause');
        Route::post('{id}/resume', 'resume')->whereUuid('id')->name('resume');
    });
    Route::controller(SaleController::class)->prefix('sales')->name('sales.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('{id}', 'update')->whereUuid('id')->name('update');
        Route::post('{id}/open', 'open')->whereUuid('id')->name('open');
        Route::post('{id}/pause', 'pause')->whereUuid('id')->name('pause');
        Route::post('{id}/cancel', 'cancel')->whereUuid('id')->name('cancel');
        Route::put('{id}/sold-out-options', 'soldOut')->whereUuid('id')->name('sold-out-options');
    });
});
