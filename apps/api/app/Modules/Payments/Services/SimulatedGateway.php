<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Faux agrégateur, pour développer et tester : réussir, échouer, tarder ou se tromper de somme, sans argent.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Contracts\PaymentState;
use Illuminate\Support\Facades\Cache;

final class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simule';
    }

    public function create(string $reference, int $total, int $fee, string $description, string $returnUrl): array
    {
        $asked = $total - $fee;
        Cache::put($this->key($reference), ['status' => 'waiting', 'amount' => $asked, 'debited' => $total, 'fee' => $fee, 'return' => $returnUrl], now()->addDays(2));

        return ['id' => $reference, 'url' => config('app.web_url').'/paiement-simule/'.$reference, 'asked' => $asked];
    }

    public function read(string $id): PaymentState
    {
        $state = Cache::get($this->key($id));

        return $state === null ? new PaymentState('expired') : new PaymentState($state['status'], $state['amount'], $state['debited'], $state['fee']);
    }

    /**
     * Joue la réponse du client.
     *
     * @param  'approved'|'refused'|'wrong_amount'  $result
     * @return string|null adresse de retour ; rien si ce paiement n'existe pas
     */
    public function answer(string $id, string $result): ?string
    {
        $state = Cache::get($this->key($id));
        if ($state === null) {
            return null;
        }
        if ($result !== 'refused') {
            $state['status'] = 'approved';
            $state['amount'] -= $result === 'wrong_amount' ? 100 : 0;
        }
        Cache::put($this->key($id), $state, now()->addDays(2));

        return $state['return'];
    }

    private function key(string $id): string
    {
        return 'paiement-simule:'.$id;
    }
}
