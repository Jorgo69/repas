<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Passe une boutique en vérification dès que la pièce et le numéro de retrait sont là.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Services;

use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ShopReviews
{
    /** Ajoute la pièce à vérifier. Une pièce encore en attente est remplacée. */
    public function addDocument(Shop $shop, string $fileId): void
    {
        $changed = DB::table('shop_reviews_by_team')->where('shop_id', $shop->id)->whereNull('result')->update(['id_document_file_id' => $fileId, 'updated_at' => now()]);
        if ($changed === 0) {
            $this->insert($shop, $fileId);
        }
        $this->submit($shop);
    }

    /** Envoie à l'équipe si tout est prêt. Après une correction du seul numéro, la dernière pièce ressert. */
    public function submit(Shop $shop): void
    {
        if (! in_array($shop->status, [ShopStatus::Incomplete, ShopStatus::ToFix], true) || ! PayoutAccount::query()->where('shop_id', $shop->id)->exists()) {
            return;
        }
        $last = DB::table('shop_reviews_by_team')->where('shop_id', $shop->id)->orderByDesc('id')->first();
        if ($last === null) {
            return;
        }
        if ($last->result !== null) {
            $this->insert($shop, (string) $last->id_document_file_id);
        }
        $shop->update(['status' => ShopStatus::ToReview, 'status_reason' => null]);
    }

    private function insert(Shop $shop, string $fileId): void
    {
        DB::table('shop_reviews_by_team')->insert(['id' => (string) Str::uuid7(), 'shop_id' => $shop->id, 'id_document_file_id' => $fileId, 'created_at' => now(), 'updated_at' => now()]);
    }
}
