<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Confirmations envoyées par FedaPay. Elles préviennent, elles ne prouvent rien : on relit toujours.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Modules\Payments\Jobs\CheckPayment;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class WebhookController
{
    /** Au-delà, un message intercepté et rejoué est refusé. FedaPay signe à nouveau chaque essai. */
    private const TOLERANCE_SECONDS = 300;

    /**
     * Reçoit une confirmation signée.
     *
     * @response array{received: true}
     */
    public function fedapay(Request $request): JsonResponse
    {
        if (! $this->isSigned($request->getContent(), (string) $request->header('X-FEDAPAY-SIGNATURE'))) {
            return new JsonResponse(['received' => false], 400);
        }
        $name = $request->string('name')->toString();
        $id = $request->input('entity.id');
        // Ni nom ni numéro du client : seulement de quoi suivre l'incident
        $new = DB::table('payment_events')->insertOrIgnore([
            'id' => (string) Str::uuid7(), 'provider' => 'fedapay', 'external_id' => Str::limit((string) ($request->input('id') ?? $name.':'.$id.':'.$request->input('entity.updated_at')), 80, ''),
            'payload' => (string) json_encode(['name' => $name, 'transaction' => $id, 'status' => $request->input('entity.status')]), 'processed_at' => now(), 'created_at' => now(),
        ]);
        $payment = $new === 1 && is_scalar($id) && str_starts_with($name, 'transaction.') ? Payment::query()->where('provider', 'fedapay')->where('provider_reference', (string) $id)->first() : null;
        if ($payment !== null) {
            CheckPayment::dispatch($payment->id)->afterCommit();
        }

        return new JsonResponse(['received' => true]);
    }

    /** Signature « t=heure,s=empreinte » de « heure.contenu ». */
    private function isSigned(string $content, string $header): bool
    {
        $secret = (string) config('services.fedapay.webhook_secret');
        $time = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = explode('=', trim($part), 2) + [1 => ''];
            $key === 't' ? $time = $value : ($key === 's' ? $signatures[] = $value : null);
        }
        if ($secret === '' || ! ctype_digit((string) $time) || abs(now()->getTimestamp() - (int) $time) > self::TOLERANCE_SECONDS) {
            return false;
        }
        $expected = hash_hmac('sha256', $time.'.'.$content, $secret);

        return array_filter($signatures, static fn (string $signature): bool => hash_equals($expected, $signature)) !== [];
    }
}
