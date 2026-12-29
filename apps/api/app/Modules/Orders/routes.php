<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Adresses des commandes.
 */

declare(strict_types=1);

use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Orders\Controllers\TeamOrderController;
use App\Modules\Orders\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:order')->name('orders.store');
Route::get('me/orders', [OrderController::class, 'mine'])->middleware('auth:user')->name('me.orders.index');
Route::get('tracking/{token}', [TrackingController::class, 'show'])->middleware('throttle:public')->name('tracking.show');
Route::get('team/orders', [TeamOrderController::class, 'index'])->middleware(['auth:staff', 'role:support,finance'])->name('team.orders.index');
