<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Réclamation : signaler, répondre, trancher. L'argent de la commande attend la décision.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Services\ShopAccess;
use App\Modules\Trust\Enums\ClaimStatus;
use App\Modules\Trust\Enums\ClaimType;
use App\Modules\Trust\Models\Claim;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

/** À appeler dans une transaction, commande verrouillée. */
final class Claims
{
    private const PATH = '/ma-boutique/problemes';

    public function __construct(private readonly ClaimMoney $money, private readonly ShopAccess $shops, private readonly Messenger $messenger, private readonly TrackingLink $links, private readonly Settings $settings) {}

    /** @return list<ClaimType> problèmes que ce client peut signaler maintenant */
    public function possible(Order $order): array
    {
        $last = Claim::query()->where('order_id', $order->id)->orderByDesc('id')->first();
        // Un autre plat promis et jamais venu peut se signaler à son tour
        if ($last !== null && ($last->status->isOpen() || $last->outcome !== 'new_dish')) {
            return [];
        }
        if ($order->status->isRunning()) {
            return $order->slot->ends_at->isPast() ? [ClaimType::NotReceived] : [];
        }
        $isDone = in_array($order->status, [OrderStatus::Delivered, OrderStatus::CustomerAbsent], true);
        if (! $isDone || $order->delivered_at?->addDays($this->settings->int('claim_days'))->isPast() !== false) {
            return [];
        }
        if ($order->status === OrderStatus::CustomerAbsent) {
            return [ClaimType::NotReceived];
        }

        // Il a donné son code : le plat est bien arrivé
        return array_values(array_filter(ClaimType::cases(), static fn (ClaimType $type): bool => $type !== ClaimType::NotReceived || $order->delivery_proof !== 'code'));
    }

    /**
     * Le client signale un problème.
     *
     * @param  array{type: string, description: string, wish: 'partial_refund'|'full_refund'|'new_dish', amount?: int|null, file_ids?: list<string>|null}  $data
     */
    public function report(Order $order, array $data): Claim
    {
        $type = ClaimType::from($data['type']);
        if (! in_array($type, $this->possible($order), true)) {
            throw new ApiException(ErrorCode::WrongStep, 'Ce problème ne peut pas être signalé maintenant.');
        }
        $amount = match ($data['wish']) {
            'new_dish' => null, 'full_refund' => $this->money->max($order->id, $order->total_amount), default => (int) ($data['amount'] ?? 0),
        };
        if ($data['wish'] === 'partial_refund' && ($type === ClaimType::NotReceived || $amount < 1 || $amount >= $order->total_amount)) {
            throw ApiException::field('amount', $type === ClaimType::NotReceived ? 'Rien n’est arrivé : demandez tout votre argent, ou votre plat.' : 'Donnez une somme plus petite que le total.');
        }
        $photos = array_values(array_unique($data['file_ids'] ?? []));
        if (StoredFile::query()->whereKey($photos)->where('purpose', FilePurpose::Claim)->where('order_id', $order->id)->count() !== count($photos)) {
            throw ApiException::field('file_ids', 'Renvoyez vos photos.');
        }
        $isPoisoning = $type === ClaimType::FoodPoisoning;
        $claim = Claim::query()->create([
            'order_id' => $order->id, 'type' => $type, 'description' => trim($data['description']), 'wish' => $data['wish'], 'wished_amount' => $amount,
            'shop_answer_before' => now()->addHours((int) ($order->rules['claim_answer_hours'] ?? $this->settings->int('claim_answer_hours'))), 'status' => $isPoisoning ? ClaimStatus::ToDecide : ClaimStatus::Reported,
        ]);
        DB::table('claim_files')->insert(array_map(static fn (string $id): array => ['claim_id' => $claim->id, 'file_id' => $id], $photos));
        $shop = $order->sale->shop;
        // Santé d'abord : plus de vente le temps de vérifier (parcours de l'équipe)
        if ($isPoisoning && $shop->status === ShopStatus::Approved) {
            $this->shops->suspend($shop, 'Un client dit avoir été malade. Nous vérifions et nous vous appelons.');
        }
        $this->shops->tell($shop, 'claim_new', ['reference' => $order->reference, 'name' => $order->customer_name, 'hours' => (int) ceil(now()->diffInHours($claim->shop_answer_before))], $claim->id, self::PATH);

        return $claim->setRelation('order', $order);
    }

    /** La vendeuse répond : d'accord avec la demande du client, ou l'équipe tranche. */
    public function answer(Claim $claim, bool $agrees, ?string $text): void
    {
        if ($claim->status !== ClaimStatus::Reported) {
            throw new ApiException(ErrorCode::WrongStep, 'Notre équipe s’en occupe déjà.');
        }
        $claim->fill(['shop_answer' => $text, 'shop_answered_at' => now()]);
        if (! $agrees) {
            $claim->fill(['status' => ClaimStatus::ToDecide])->save();

            return;
        }
        $this->accept($claim, $claim->wish === 'new_dish' ? null : (int) $claim->wished_amount, null, null);
    }

    /**
     * L'équipe tranche, avec sa raison.
     *
     * @param  'refund'|'new_dish'|'refuse'  $decision
     */
    public function decide(Claim $claim, string $decision, ?int $amount, string $reason, string $staffId): void
    {
        if (! $claim->status->isOpen()) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        if ($decision !== 'refuse') {
            $this->accept($claim, $decision === 'refund' ? (int) $amount : null, $reason, $staffId);

            return;
        }
        $claim->update(['status' => ClaimStatus::Refused, 'decision_reason' => $reason, 'decided_by_staff_id' => $staffId]);
        $this->tellBoth($claim, 'claim_refused', ['reason' => $reason]);
    }

    /** Sans réponse de la vendeuse à temps, l'équipe prend la suite. */
    public function tick(): void
    {
        Claim::query()->where('status', ClaimStatus::Reported)->where('shop_answer_before', '<=', now())->update(['status' => ClaimStatus::ToDecide]);
    }

    /** Ferme la réclamation en faveur du client, puis rend l'argent s'il y en a. */
    private function accept(Claim $claim, ?int $refund, ?string $reason, ?string $staffId): void
    {
        $claim->fill(['status' => ClaimStatus::Accepted, 'outcome' => $refund === null ? 'new_dish' : 'refund', 'refund_amount' => $refund, 'decision_reason' => $reason, 'decided_by_staff_id' => $staffId])->save();
        if ($refund !== null) {
            $this->money->refund($claim, $refund, $staffId);
        }
        $this->tellBoth($claim, $refund === null ? 'claim_new_dish' : 'claim_refund', ['amount' => (int) $refund]);
    }

    /** @param  array<string, string|int>  $data */
    private function tellBoth(Claim $claim, string $template, array $data): void
    {
        $order = $claim->order;
        $data = [...$data, 'reference' => $order->reference];
        // Commande annulée : ce message-là est déjà parti
        if ($order->status !== OrderStatus::Cancelled) {
            $this->messenger->reach($order->customer_email, $order->customer_phone, $template, [...$data, 'url' => $this->links->url($order)], $claim->id);
        }
        $this->shops->tell($order->sale->shop, $template.'_shop', $data, $claim->id, self::PATH);
    }
}
