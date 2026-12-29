<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Valide, demande une correction ou refuse un compte, une seule fois, et prévient la vendeuse.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Handlers;

use App\Modules\Shops\Commands\DecideShopReview;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Audit\Audit;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class DecideShopReviewHandler implements CommandHandler
{
    public function __construct(private readonly ShopAccess $access, private readonly Audit $audit) {}

    /**
     * @param  DecideShopReview  $command
     *
     * @throws ApiException 404 inconnu, 409 déjà décidé
     */
    public function handle(Command $command): null
    {
        return DB::transaction(function () use ($command): null {
            $review = DB::table('shop_reviews_by_team')->where('id', $command->reviewId)->lockForUpdate()->first() ?? throw new ApiException(ErrorCode::NotFound);
            $shop = Shop::query()->lockForUpdate()->findOrFail((string) $review->shop_id);
            if ($review->result !== null || $shop->status !== ShopStatus::ToReview) {
                throw new ApiException(ErrorCode::AlreadyTaken);
            }
            DB::table('shop_reviews_by_team')->where('id', $review->id)->update(['result' => $command->result, 'reason' => $command->reason, 'staff_id' => $command->staffId, 'decided_at' => now(), 'updated_at' => now()]);
            $shop->update(['status' => $command->result, 'status_reason' => $command->reason]);
            if ($command->result === 'approved') {
                PayoutAccount::query()->where('shop_id', $shop->id)->whereNull('verified_at')->update(['verified_at' => now()]);
            }
            $this->audit->record('shop.'.$command->result, 'shop', $shop->id, ['raison' => $command->reason]);
            $this->access->tell($shop, 'shop_'.$command->result, ['reason' => (string) $command->reason], $review->id);

            return null;
        });
    }
}
