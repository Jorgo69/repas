<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Relit un paiement en arrière-plan.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Jobs;

use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\Payments;
use App\Shared\Errors\ApiException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CheckPayment implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Une seule vérification de ce paiement en attente à la fois. */
    public int $uniqueFor = 60;

    public function __construct(private readonly string $paymentId) {}

    public function uniqueId(): string
    {
        return $this->paymentId;
    }

    /** Agrégateur en panne : l'horloge reviendra, inutile de crier. */
    public function handle(Payments $payments): void
    {
        $payment = Payment::query()->whereNull('confirmed_at')->find($this->paymentId);
        if ($payment === null) {
            return;
        }
        try {
            $payments->refresh($payment);
        } catch (ApiException) {
            $payment->update(['next_check_at' => now()->addMinutes(2)]);
        }
    }
}
