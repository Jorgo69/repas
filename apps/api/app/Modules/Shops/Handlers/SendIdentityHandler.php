<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Garde la pièce, le nom et l'accord, puis envoie à l'équipe si tout est prêt.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Handlers;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Services\Photos;
use App\Modules\Identity\Services\Consents;
use App\Modules\Shops\Commands\SendIdentity;
use App\Modules\Shops\Enums\ShopStatus;
use App\Modules\Shops\Services\ShopReviews;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class SendIdentityHandler implements CommandHandler
{
    public function __construct(private readonly Photos $photos, private readonly Consents $consents, private readonly ShopReviews $reviews) {}

    /**
     * @param  SendIdentity  $command
     *
     * @throws ApiException 409 si le compte n'attend pas de pièce
     */
    public function handle(Command $command): null
    {
        $shop = $command->shop;
        if (! in_array($shop->status, [ShopStatus::Incomplete, ShopStatus::ToFix, ShopStatus::ToReview], true)) {
            throw new ApiException(ErrorCode::WrongStep);
        }
        $this->photos->mine($command->fileId, $shop->user_id, FilePurpose::Identity, 'file_id');
        DB::transaction(function () use ($command, $shop): void {
            // Nom de la pièce : vu par l'équipe seulement
            $shop->user->update(['name' => $command->fullName]);
            $this->consents->accept('vendor_terms', $shop->user_id);
            $this->reviews->addDocument($shop, $command->fileId);
        });

        return null;
    }
}
