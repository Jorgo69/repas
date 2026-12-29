<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Lance les paiements, puis relit leur état réel chez l'agrégateur. Rien d'autre ne prouve un paiement.
 */

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\Portions;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

final class Payments
{
    /** Un lien FedaPay vit 24 h. On en refait un un peu avant. */
    private const LINK_HOURS = 23;

    /** Réservations par commande : relancer sans fin bloquerait le plat des autres. */
    private const MAX_RESERVATIONS = 3;

    public function __construct(
        private readonly PaymentGateway $gateway, private readonly PaymentRecorder $recorder, private readonly OrderSteps $steps,
        private readonly Portions $portions, private readonly TrackingLink $links, private readonly Settings $settings,
    ) {}

    /**
     * Rend la page où payer. Un seul lien par commande : après un refus, on repaie sur le même, donc jamais deux fois.
     *
     * @return string|null adresse ; rien si la commande est en fait déjà payée
     *
     * @throws ApiException 409 plus de portion ou vente fermée, 503 agrégateur injoignable
     */
    public function start(Order $order): ?string
    {
        $current = Payment::query()->where('order_id', $order->id)->where('status', PaymentStatus::Started)->where('created_at', '>', now()->subHours(self::LINK_HOURS))->latest()->first();
        // Il a peut-être payé juste avant de perdre le réseau
        if ($current !== null && $this->refresh($current)->status !== PaymentStatus::Started) {
            return null;
        }

        return DB::transaction(function () use ($order, $current): string {
            $order = $this->steps->lock($order->id);
            $this->hold($order);
            if ($current !== null) {
                return (string) $current->pay_url_encrypted;
            }
            $reference = $order->reference.'-'.(Payment::query()->where('order_id', $order->id)->count() + 1);
            $made = $this->gateway->create($reference, $order->total_amount, $order->payment_fee_amount, 'Commande '.$order->reference, $this->links->url($order));
            Payment::query()->create([
                'order_id' => $order->id, 'provider' => $this->gateway->name(), 'merchant_reference' => $reference, 'provider_reference' => $made['id'], 'pay_url_encrypted' => $made['url'],
                'asked_amount' => $made['asked'], 'amount' => $order->total_amount, 'next_check_at' => now()->addMinute(),
            ]);

            return $made['url'];
        });
    }

    /** Relit un paiement et enregistre ce qui a changé. */
    public function refresh(Payment $payment): Payment
    {
        // L'appel extérieur se fait hors de tout verrou
        $state = $this->gateway->read((string) $payment->provider_reference);

        return DB::transaction(fn (): Payment => $this->recorder->record($payment, $state));
    }

    /** Vérifie que les plats sont encore réservés, ou les reprend s'il en reste. */
    private function hold(Order $order): void
    {
        if ($order->status === OrderStatus::ToPay && $order->reserved_until?->isFuture()) {
            return;
        }
        if (! in_array($order->status, [OrderStatus::ToPay, OrderStatus::Expired], true)) {
            throw new ApiException(ErrorCode::WrongStep, 'Cette commande n’est plus à payer.');
        }
        if (! $order->sale->takesOrders()) {
            throw new ApiException(ErrorCode::SaleClosed);
        }
        if ($order->reservations >= self::MAX_RESERVATIONS) {
            throw new ApiException(ErrorCode::WrongStep, 'Le temps pour payer est passé. Refaites votre commande.');
        }
        if ($order->status === OrderStatus::Expired) {
            $this->portions->checkLimit($this->portions->of($order), $order->customer_phone, $order->id);
            $this->portions->take($this->portions->of($order));
        }
        $this->steps->move($order, OrderStatus::ToPay, 'customer', null, null, ['reserved_until' => now()->addMinutes($this->settings->int('reservation_minutes')), 'reservations' => $order->reservations + 1]);
    }
}
