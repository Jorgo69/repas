<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Branche l'agrégateur choisi et l'horloge des paiements.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

declare(strict_types=1);

namespace App\Modules\Payments\Providers;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Jobs\CheckPayment;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\FedaPayGateway;
use App\Modules\Payments\Services\PaymentsTodo;
use App\Modules\Payments\Services\SimulatedGateway;
use App\Modules\Team\Contracts\TodoSource;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

final class PaymentsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // En ligne, jamais de faux paiement, même si le réglage est oublié
        $this->app->bind(PaymentGateway::class, static fn ($app) => $app->make(config('services.fedapay.mode') === 'simule' && ! $app->isProduction() ? SimulatedGateway::class : FedaPayGateway::class));
        $this->app->tag(PaymentsTodo::class, TodoSource::TAG);
    }

    /** Chaque minute, relit les paiements en attente : aucun n'est perdu si une confirmation n'arrive pas. */
    public function boot(): void
    {
        parent::boot();
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static function (): void {
                Payment::query()->where('next_check_at', '<=', now())->orderBy('next_check_at')->limit(200)->pluck('id')->each(static fn (string $id) => CheckPayment::dispatch($id));
            })->name('paiements')->everyMinute()->withoutOverlapping(5);
        });
    }
}
