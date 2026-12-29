<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Prépare, part, remet le plat avec le code, ou note l'absence.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Sales\Services\Calendar;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Mêmes règles pour la vendeuse et le livreur. La commande doit être verrouillée par l'appelant.
 * Une action déjà faite répond « d'accord » : le téléphone la renvoie au retour du réseau.
 */
final class Handover
{
    private const MAX_CODE_TRIES = 5;

    /** La vendeuse peut redonner cinq essais, deux fois : au-delà, un code se devinerait. */
    private const MAX_UNBLOCKS = 2;

    private const MEMORY_SECONDS = 30 * 86400;

    public function __construct(private readonly OrderSteps $steps, private readonly Release $release, private readonly Messenger $messenger, private readonly TrackingLink $links) {}

    /**
     * « Je pars » : le client est prévenu une fois.
     *
     * @param  'shop'|'courier'  $actor
     */
    public function start(Order $order, string $actor, ?string $actorId = null): void
    {
        $this->advance($order, OrderStatus::OnTheWay, 'delivery', $actor, $actorId, 'order_on_the_way');
    }

    /** Prête à retirer : le client est prévenu une fois. */
    public function ready(Order $order, string $actorId): void
    {
        $this->advance($order, OrderStatus::ReadyForPickup, 'pickup', 'shop', $actorId, 'order_ready');
    }

    /**
     * Remet le plat. Avec le code, l'argent se libère tout de suite ; sans code, après un délai.
     *
     * @param  'shop'|'courier'  $actor
     *
     * @throws ApiException 422 mauvais code, 429 trop d'essais, 409 étape ou jour impossible
     */
    public function finish(Order $order, ?string $code, string $actor, ?string $actorId = null): void
    {
        if ($order->status === OrderStatus::Delivered) {
            return;
        }
        // Un client dit absent peut encore venir chercher son plat, avec son code
        if (! $order->status->isRunning() && ! ($order->status === OrderStatus::CustomerAbsent && $code !== null)) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $code === null ? $this->mustBeTheDay($order) : $this->checkCode($order, $code);
        $this->steps->move($order, OrderStatus::Delivered, $actor, $actorId, null, ['delivered_at' => now(), 'delivery_proof' => $code === null ? 'declared' : 'code', 'delivery_problem' => null]);
        if ($code !== null) {
            $this->release->release($order);
        }
    }

    /**
     * Client absent. La vendeuse est payée quand même, après le même délai qu'une remise sans code.
     *
     * @param  'shop'|'courier'  $actor
     */
    public function absent(Order $order, string $actor, ?string $actorId = null): void
    {
        if ($order->status === OrderStatus::CustomerAbsent) {
            return;
        }
        if (! $order->status->isRunning()) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $this->mustBeTheDay($order);
        $this->steps->move($order, OrderStatus::CustomerAbsent, $actor, $actorId, null, ['delivered_at' => now()]);
        $this->messenger->reach($order->customer_email, $order->customer_phone, 'order_absent', ['reference' => $order->reference, 'url' => $this->links->url($order)], $order->id);
    }

    /** Redonne cinq essais. */
    public function unblock(Order $order): void
    {
        if (! RateLimiter::attempt("code-deblocage:{$order->id}", self::MAX_UNBLOCKS, static fn (): bool => true, self::MEMORY_SECONDS)) {
            throw new ApiException(ErrorCode::SlowDown, 'Trop d’essais. Choisissez « Remis sans code ».');
        }
        RateLimiter::clear("code-remise:{$order->id}");
    }

    /** Plus aucun essai de code possible. */
    public function isBlocked(Order $order): bool
    {
        return RateLimiter::tooManyAttempts("code-remise:{$order->id}", self::MAX_CODE_TRIES);
    }

    /**
     * Passe à une étape d'avant remise, puis prévient.
     *
     * @param  'shop'|'courier'  $actor
     */
    private function advance(Order $order, OrderStatus $to, string $mode, string $actor, ?string $actorId, string $template): void
    {
        if ($order->status === $to) {
            return;
        }
        if ($order->mode !== $mode || ! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true)) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $this->steps->move($order, $to, $actor, $actorId);
        $this->messenger->reach($order->customer_email, $order->customer_phone, $template, ['shop' => $order->sale->shop->name, 'reference' => $order->reference, 'url' => $this->links->url($order)], $order->id);
    }

    /** Compare le code, cinq fois au plus. Le compteur survit à une action annulée. */
    private function checkCode(Order $order, string $code): void
    {
        if ($this->isBlocked($order)) {
            throw new ApiException(ErrorCode::SlowDown, 'Trop d’essais. La vendeuse peut débloquer le code.');
        }
        if (! hash_equals((string) $order->handover_code_encrypted, $code)) {
            RateLimiter::hit("code-remise:{$order->id}", self::MEMORY_SECONDS);
            throw ApiException::field('code', 'Code incorrect.', ErrorCode::WrongCode);
        }
        RateLimiter::clear("code-remise:{$order->id}");
    }

    /** Sans code, on ne déclare rien avant le jour prévu : l'argent partirait pour un plat pas encore cuisiné. */
    private function mustBeTheDay(Order $order): void
    {
        if (now(Calendar::ZONE)->toDateString() < $order->slot->starts_at->setTimezone(Calendar::ZONE)->toDateString()) {
            throw new ApiException(ErrorCode::WrongStep, 'Pas encore : la remise est prévue '.Calendar::say($order->slot->starts_at).'.');
        }
    }
}
