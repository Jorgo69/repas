<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Nouvelle date : la vendeuse propose, chaque client accepte ou est remboursé.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\DateChange;
use App\Modules\Orders\Models\Order;
use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleSlot;
use App\Modules\Sales\Services\Calendar;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Jamais de livraison déplacée sans l'accord du client (décision 02). */
final class DateChanges
{
    /** Au-delà, mieux vaut annuler : le plat n'est plus celui qu'on attendait. */
    private const MAX_DAYS = 14;

    public function __construct(private readonly OrderSteps $steps, private readonly Cancellation $cancellation, private readonly Messenger $messenger, private readonly TrackingLink $links, private readonly Settings $settings) {}

    /**
     * Déplace un jour de vente. Le jour fermé ne se propose plus ; chaque commande payée attend une réponse.
     *
     * @return int clients à qui on demande
     */
    public function propose(Sale $sale, SaleSlot $slot, CarbonImmutable $from, CarbonImmutable $to, string $reason): int
    {
        if ($slot->is_closed || $sale->isUpcoming() || $sale->status === SaleStatus::Cancelled) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        if ($from->isPast() || $to->lessThanOrEqualTo($from) || $from->equalTo($slot->starts_at) || $from->greaterThan(now()->addDays(self::MAX_DAYS))) {
            throw ApiException::field('starts_at', 'Choisissez une autre date, dans les '.self::MAX_DAYS.' jours.');
        }
        /** @var SaleSlot $new */
        $new = $sale->slots()->create(['starts_at' => $from, 'ends_at' => $to]);
        $slot->update(['is_closed' => true]);
        // Une vente déjà terminée reprend, le temps de cette remise
        if ($sale->status === SaleStatus::Done) {
            $sale->update(['status' => SaleStatus::Closed]);
        }
        $wait = now()->toImmutable()->addHours($this->settings->int('date_answer_hours'));
        $before = $slot->starts_at->isFuture() ? $wait->min($slot->starts_at) : $wait;
        $asked = 0;
        foreach (Order::query()->where('slot_id', $slot->id)->whereIn('status', OrderStatus::notHanded())->orderBy('id')->pluck('id') as $id) {
            $order = $this->steps->lock($id);
            // Pas encore payée : on ne peut pas tenir la promesse, la réservation tombe
            if ($order->status === OrderStatus::ToPay) {
                $this->cancellation->cancel($order, RefundCause::ShopCancel, 'shop', $sale->shop->user_id, $reason);

                continue;
            }
            DateChange::query()->create(['order_id' => $order->id, 'new_slot_id' => $new->id, 'reason' => $reason, 'answer_before' => $before]);
            $this->messenger->reach($order->customer_email, $order->customer_phone, 'date_change', ['shop' => $sale->shop->name, 'when' => Calendar::say($from, true), 'before' => Calendar::say($before, true), 'url' => $this->links->url($order)], $order->id.':'.$new->id);
            $asked++;
        }

        return $asked;
    }

    /** Le client répond. Un refus annule et rembourse tout. */
    public function answer(Order $order, bool $accepts): void
    {
        $change = $this->pending($order) ?? throw new ApiException(ErrorCode::WrongStep, 'Cette proposition n’attend plus de réponse.');
        if ($accepts) {
            $change->update(['answer' => 'accepted']);
            $this->steps->move($order, $order->status, 'customer', $order->user_id, null, ['slot_id' => $change->new_slot_id], ['avant' => ['slot_id' => $order->slot_id], 'apres' => ['slot_id' => $change->new_slot_id]]);

            return;
        }
        $change->update(['answer' => 'refused']);
        $this->cancellation->cancel($order, RefundCause::ShopCancel, 'customer', $order->user_id, null);
    }

    /** Proposition qui attend encore une réponse. */
    public function pending(Order $order): ?DateChange
    {
        return $order->status->isRunning() ? DateChange::query()->with('slot')->where('order_id', $order->id)->whereNull('answer')->first() : null;
    }

    /** Sans réponse à temps : annulée et remboursée. */
    public function tick(): void
    {
        foreach (DateChange::query()->whereNull('answer')->where('answer_before', '<=', now())->limit(500)->get() as $late) {
            DB::transaction(function () use ($late): void {
                $order = $this->steps->lock($late->order_id);
                $change = DateChange::query()->lockForUpdate()->findOrFail($late->id);
                if ($change->answer !== null) {
                    return;
                }
                $change->update(['answer' => 'refused']);
                if ($order->status->isRunning()) {
                    $this->cancellation->cancel($order, RefundCause::ShopCancel, 'system', null, 'Nouvelle date sans réponse.');
                }
            });
        }
    }
}
