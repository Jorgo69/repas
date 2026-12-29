<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Adresses des gains, des retraits, des remboursements et de la caisse.
 */

declare(strict_types=1);

use App\Modules\Payouts\Controllers\CashController;
use App\Modules\Payouts\Controllers\EarningsController;
use App\Modules\Payouts\Controllers\TeamPayoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->controller(EarningsController::class)->group(function (): void {
    Route::get('earnings', 'show')->name('earnings.show');
    Route::post('withdrawals', 'store')->middleware('throttle:withdrawal')->name('withdrawals.store');
    Route::post('withdrawals/{id}/cancel', 'cancel')->whereUuid('id')->name('withdrawals.cancel');
});
Route::prefix('team')->name('team.')->middleware(['auth:staff', 'role:finance'])->group(function (): void {
    Route::controller(TeamPayoutController::class)->group(function (): void {
        Route::get('withdrawals', 'withdrawals')->name('withdrawals.index');
        Route::get('refunds', 'refunds')->name('refunds.index');
        foreach (['take' => 'take', 'sent' => 'sent', 'failed' => 'failed'] as $path => $action) {
            Route::post('{kind}/{id}/'.$path, $action)->whereIn('kind', ['withdrawals', 'refunds'])->whereUuid('id')->name('payouts.'.$path);
        }
    });
    Route::controller(CashController::class)->group(function (): void {
        Route::get('cash', 'show')->name('cash.show');
        Route::post('cash-checks', 'check')->name('cash.check');
        Route::post('fund-recoveries', 'recover')->name('cash.recover');
        Route::post('money-corrections', 'correct')->withoutMiddleware('role:finance')->middleware('role:admin')->name('cash.correct');
    });
});
