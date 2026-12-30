<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Avis : note d'une boutique, avis visibles, dépôt et réponse.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Trust\Models\Rating;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class Ratings
{
    private const SHOWN = 20;

    public function __construct(private readonly TextGuard $guard, private readonly Moderation $moderation) {}

    /** Commande livrée, pas encore notée, et jamais sa propre boutique. */
    public function canRate(Order $order): bool
    {
        $owner = $order->sale->shop->user;

        return $order->status === OrderStatus::Delivered && $order->user_id !== $owner->id && $order->customer_phone !== $owner->phone
            && Rating::query()->where('order_id', $order->id)->doesntExist();
    }

    /** Dépose un avis. Un mot douteux le garde caché jusqu'au regard de l'équipe. */
    public function give(Order $order, int $score, ?string $comment): void
    {
        if (! $this->canRate($order)) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $signals = $this->guard->check(['comment' => $comment]);
        $rating = Rating::query()->create(['order_id' => $order->id, 'shop_id' => $order->sale->shop_id, 'score' => $score, 'comment' => $comment === null || trim($comment) === '' ? null : trim($comment), 'is_hidden' => in_array(Signal::Word, $signals, true)]);
        $this->moderation->flag(SubjectType::Rating, $rating->id, $signals);
    }

    /** @return array{average: float, count: int}|null note d'une boutique ; vide sans avis */
    public function summary(string $shopId): ?array
    {
        return $this->summaries([$shopId])[$shopId] ?? null;
    }

    /**
     * Notes de plusieurs boutiques, en une seule lecture. Une boutique sans avis n'y est pas.
     *
     * @param  list<string>  $shopIds
     * @return array<string, array{average: float, count: int}>
     */
    public function summaries(array $shopIds): array
    {
        return DB::table('ratings')->whereIn('shop_id', $shopIds)->where('is_hidden', false)->groupBy('shop_id')->selectRaw('shop_id, count(*) as count, avg(score) as average')->get()
            ->mapWithKeys(static fn (\stdClass $row): array => [(string) $row->shop_id => ['average' => round((float) $row->average, 1), 'count' => (int) $row->count]])->all();
    }

    /** @return list<array{id: string, score: int, name: string, comment: string|null, reply: string|null, at: string}> derniers avis visibles */
    public function latest(string $shopId): array
    {
        return array_values(DB::table('ratings')->join('orders', 'orders.id', '=', 'order_id')->where('shop_id', $shopId)->where('is_hidden', false)->orderByDesc('ratings.created_at')->limit(self::SHOWN)
            ->get(['ratings.*', 'orders.customer_name'])->map(static fn ($one): array => [
                // Le prénom seulement : un avis est public
                'id' => $one->id, 'score' => (int) $one->score, 'name' => explode(' ', trim($one->customer_name))[0], 'comment' => $one->comment, 'reply' => $one->shop_reply, 'at' => CarbonImmutable::parse($one->created_at)->toIso8601ZuluString(),
            ])->all());
    }
}
