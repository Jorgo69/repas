<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Adresses des commandes.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:28
 */

declare(strict_types=1);

use App\Modules\Orders\Controllers\CourierController;
use App\Modules\Orders\Controllers\CourierLinkController;
use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Orders\Controllers\ShopOrderController;
use App\Modules\Orders\Controllers\TeamOrderController;
use App\Modules\Orders\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:order')->name('orders.store');
Route::get('me/orders', [OrderController::class, 'mine'])->middleware('auth:user')->name('me.orders.index');
Route::get('tracking/{token}', [TrackingController::class, 'show'])->middleware('throttle:public')->name('tracking.show');
Route::get('team/orders', [TeamOrderController::class, 'index'])->middleware(['auth:staff', 'role:support,finance'])->name('team.orders.index');
Route::put('tracking/{token}/position', [TrackingController::class, 'position'])->middleware('throttle:public')->name('tracking.position');
Route::post('tracking/{token}/call-request', [TrackingController::class, 'callRequest'])->middleware('throttle:help')->name('tracking.call-request');
Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->group(function (): void {
    Route::get('sales/{id}/orders', [ShopOrderController::class, 'index'])->whereUuid('id')->name('sales.orders');
    Route::post('sales/{id}/start-cooking', [ShopOrderController::class, 'cook'])->whereUuid('id')->name('sales.start-cooking');
    Route::post('sales/{id}/courier-links', [CourierLinkController::class, 'store'])->whereUuid('id')->name('courier-links.store');
    Route::delete('courier-links/{id}', [CourierLinkController::class, 'destroy'])->whereUuid('id')->name('courier-links.destroy');
    Route::post('orders/{id}/{action}', [ShopOrderController::class, 'act'])->whereUuid('id')->whereIn('action', ['ready', 'handover', 'absent', 'called', 'unblock-code'])->name('orders.act');
});
Route::prefix('courier/{token}')->name('courier.')->middleware('throttle:public')->controller(CourierController::class)->group(function (): void {
    Route::get('/', 'show')->name('show');
    Route::post('orders/{id}/problem', 'problem')->whereUuid('id')->name('problem');
    Route::post('orders/{id}/position-request', 'position')->whereUuid('id')->name('position-request');
    Route::post('orders/{id}/{action}', 'act')->whereUuid('id')->whereIn('action', ['start', 'handover', 'absent'])->name('act');
});
