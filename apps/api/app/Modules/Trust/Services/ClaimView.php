<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Réclamation vue par le client, la vendeuse et l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderView;
use App\Modules\Trust\Models\Claim;
use App\Modules\Trust\Models\Rating;
use Illuminate\Support\Facades\DB;

final class ClaimView
{
    public function __construct(private readonly Photos $photos, private readonly OrderView $orders, private readonly Claims $claims, private readonly ClaimMoney $money, private readonly Ratings $ratings) {}

    /** @return array<string, mixed> partie « confiance » de la page de suivi */
    public function tracking(Order $order): array
    {
        $claim = Claim::query()->where('order_id', $order->id)->orderByDesc('id')->first();
        $rating = Rating::query()->where('order_id', $order->id)->first();

        return [
            'claim' => $claim === null ? null : ['type' => $claim->type->value, 'status' => $claim->status->value, 'outcome' => $claim->outcome, 'refund_amount' => $claim->refund_amount, 'shop_answer' => $claim->shop_answer, 'decision_reason' => $claim->decision_reason],
            'claim_types' => array_map(static fn ($type): string => $type->value, $this->claims->possible($order)),
            'rating' => $rating === null ? null : ['score' => $rating->score, 'comment' => $rating->comment, 'reply' => $rating->shop_reply], 'can_rate' => $this->ratings->canRate($order),
        ];
    }

    /** @return array<string, mixed> ce que la vendeuse et l'équipe lisent */
    public function line(Claim $claim): array
    {
        $order = $claim->order;
        $files = StoredFile::query()->whereIn('id', DB::table('claim_files')->where('claim_id', $claim->id)->pluck('file_id'))->get();

        return [
            'id' => $claim->id, 'reference' => $order->reference, 'type' => $claim->type->value, 'status' => $claim->status->value, 'description' => $claim->description, 'wish' => $claim->wish, 'wished_amount' => $claim->wished_amount,
            'name' => $order->customer_name, 'items' => $this->orders->items($order), 'photos' => array_values($files->map(fn (StoredFile $file): ?string => $this->photos->privateUrl($file))->filter()->all()),
            'shop_answer' => $claim->shop_answer, 'answer_before' => $claim->shop_answer_before->toIso8601ZuluString(), 'outcome' => $claim->outcome, 'refund_amount' => $claim->refund_amount, 'decision_reason' => $claim->decision_reason, 'created_at' => $claim->created_at->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> avec l'historique des deux personnes, pour trancher */
    public function forTeam(Claim $claim): array
    {
        $order = $claim->order;
        $claims = static fn (string $column, string $value): int => DB::table('claims')->join('orders', 'orders.id', '=', 'order_id')->join('sales', 'sales.id', '=', 'sale_id')->where($column, $value)->count();
        $orders = static fn (string $column, string $value): int => DB::table('orders')->join('sales', 'sales.id', '=', 'sale_id')->where($column, $value)->whereNotNull('paid_at')->count();

        return [
            ...$this->line($claim), 'shop_id' => $order->sale->shop_id, 'shop_name' => $order->sale->shop->name, 'shop_phone' => $order->sale->shop->user->phone, 'customer_phone' => $order->customer_phone, 'order_status' => $order->status->value, 'delivery_proof' => $order->delivery_proof,
            'total' => $order->total_amount, 'max_refund' => $this->money->max($order->id, $order->total_amount), 'is_released' => $order->released_at !== null,
            'customer_history' => ['orders' => $orders('customer_phone', $order->customer_phone), 'claims' => $claims('customer_phone', $order->customer_phone)],
            'shop_history' => ['orders' => $orders('shop_id', $order->sale->shop_id), 'claims' => $claims('shop_id', $order->sale->shop_id)],
        ];
    }
}
