<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Adresses des paiements.
 */

declare(strict_types=1);

use App\Modules\Payments\Controllers\PaymentController;
use App\Modules\Payments\Controllers\SimulatedPaymentController;
use App\Modules\Payments\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('tracking/{token}/payments', [PaymentController::class, 'store'])->middleware('throttle:payment')->name('tracking.payments.store');
Route::post('tracking/{token}/payment-check', [PaymentController::class, 'check'])->middleware('throttle:payment-check')->name('tracking.payment-check');
Route::post('webhooks/fedapay', [WebhookController::class, 'fedapay'])->name('webhooks.fedapay');
// Fausse page de paiement : jamais avec de vrais appels, jamais en ligne
if (config('services.fedapay.mode') === 'simule' && ! app()->isProduction()) {
    Route::post('simulated-payments/{reference}', [SimulatedPaymentController::class, 'store'])->name('simulated-payments.store');
}
