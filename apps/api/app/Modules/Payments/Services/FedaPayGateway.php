<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: FedaPay. Aucune donnée du client ne part : il donne lui-même son numéro sur la page de paiement.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Contracts\PaymentState;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class FedaPayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fedapay';
    }

    public function create(string $reference, int $total, int $fee, string $description, string $returnUrl): array
    {
        // Selon le réglage du compte FedaPay, ses frais s'ajoutent à la somme ou en sont retirés
        $asked = config('services.fedapay.fees_on_top') ? $total - $fee : $total;
        $answer = $this->call('post', '/transactions', ['description' => $description, 'amount' => $asked, 'currency' => ['iso' => 'XOF'], 'callback_url' => $returnUrl, 'merchant_reference' => $reference]);

        return ['id' => (string) $answer['id'], 'url' => (string) $answer['payment_url'], 'asked' => $asked];
    }

    public function read(string $id): PaymentState
    {
        $answer = $this->call('get', '/transactions/'.rawurlencode($id));
        $status = match ($answer['status']) {
            'approved', 'transferred' => 'approved',
            'expired' => 'expired',
            // « declined » et « canceled » ne sont pas définitifs : le même lien peut encore réussir
            default => 'waiting',
        };
        $amount = (int) $answer['amount'];

        return new PaymentState($status, $amount, (int) ($answer['amount_debited'] ?? $amount), (int) ($answer['fees'] ?? 0));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, array $body = []): array
    {
        $key = (string) config('services.fedapay.secret_key');
        $host = str_starts_with($key, 'sk_live_') ? 'https://api.fedapay.com/v1' : 'https://sandbox-api.fedapay.com/v1';
        try {
            $response = Http::withToken($key)->acceptJson()->asJson()->connectTimeout(5)->timeout(12)->{$method}($host.$path, $body);
        } catch (ConnectionException) {
            throw new ApiException(ErrorCode::PaymentUnavailable);
        }
        $answer = $response->json('v1/transaction');
        if (! $response->successful() || ! is_array($answer)) {
            // Jamais la clé ni le contenu : seulement ce qu'il faut pour comprendre
            Log::error('FedaPay a refusé un appel', ['adresse' => $path, 'reponse' => $response->status(), 'raison' => $response->json('message')]);
            throw new ApiException(ErrorCode::PaymentUnavailable);
        }

        return $answer;
    }
}
