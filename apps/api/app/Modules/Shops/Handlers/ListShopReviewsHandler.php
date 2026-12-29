<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Rassemble ce qu'il faut pour valider un compte : personne, titulaire, lieu, pièce déjà vue ailleurs.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Handlers;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Query;
use App\Shared\Bus\QueryHandler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ListShopReviewsHandler implements QueryHandler
{
    /** @return list<array<string, mixed>> */
    public function handle(Query $query): array
    {
        $reviews = DB::table('shop_reviews_by_team')->whereNull('result')->orderBy('updated_at')->limit(50)->get();
        $shops = Shop::query()->with(['city', 'landmark', 'user'])->where('status', 'to_review')->findMany($reviews->pluck('shop_id'))->keyBy('id');
        $accounts = PayoutAccount::query()->whereIn('shop_id', $shops->keys())->where('is_default', true)->get()->keyBy('shop_id');
        $files = StoredFile::query()->findMany($reviews->pluck('id_document_file_id'))->keyBy('id');
        $before = DB::table('shop_reviews_by_team')->whereIn('shop_id', $shops->keys())->whereNotNull('result')->orderByDesc('id')->get()->groupBy('shop_id');
        $list = [];
        foreach ($reviews as $review) {
            $shop = $shops->get($review->shop_id);
            if ($shop === null) {
                continue;
            }
            $account = $accounts->get($shop->id);
            $list[] = [
                'id' => $review->id, 'sent_at' => CarbonImmutable::parse($review->updated_at)->toIso8601ZuluString(),
                'shop' => ['id' => $shop->id, 'name' => $shop->name, 'city' => $shop->city->name, 'place' => $shop->place_description, 'landmark' => $shop->landmark?->name],
                'person' => ['name' => $shop->user->name, 'phone' => $shop->user->phone, 'email' => $shop->user->email],
                'payout' => $account === null ? null : ['network' => $account->network->value, 'phone' => $account->phone_encrypted, 'holder_name' => $account->holder_name],
                'same_document' => $this->sameDocument($files->get($review->id_document_file_id)),
                'history' => $before->get($shop->id, collect())->map(static fn ($old): array => ['result' => $old->result, 'reason' => $old->reason])->values()->all(),
            ];
        }

        return $list;
    }

    /**
     * Boutiques d'autres personnes qui ont envoyé la même pièce.
     *
     * @return list<string>
     */
    private function sameDocument(?StoredFile $file): array
    {
        if ($file === null) {
            return [];
        }
        $people = $file->copies()->where('user_id', '<>', $file->user_id)->distinct()->pluck('user_id');

        return array_values(Shop::query()->whereIn('user_id', $people)->pluck('name')->all());
    }
}
