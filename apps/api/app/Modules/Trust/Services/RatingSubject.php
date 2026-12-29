<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Permet de signaler, masquer ou retirer un avis.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Services;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Trust\Models\Rating;

final class RatingSubject implements ModeratedSubject
{
    public function type(): SubjectType
    {
        return SubjectType::Rating;
    }

    public function isPublic(string $id): bool
    {
        return Rating::query()->whereKey($id)->where('is_hidden', false)->exists();
    }

    public function hide(string $id): void
    {
        Rating::query()->whereKey($id)->update(['is_hidden' => true]);
    }

    public function accept(string $id): void
    {
        Rating::query()->whereKey($id)->update(['is_hidden' => false]);
    }

    public function remove(string $id, string $reason): void
    {
        $this->hide($id);
    }

    public function describe(array $ids): array
    {
        return Rating::query()->with('order.sale.shop')->findMany($ids)->mapWithKeys(static fn (Rating $rating) => [$rating->id => ['title' => "Avis {$rating->score} sur 5, {$rating->order->sale->shop->name}", 'text' => $rating->comment, 'photo' => null]])->all();
    }
}
