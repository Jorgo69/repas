<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Ajoute un numéro de retrait. Un changement attend 24 h et prévient la vendeuse : un voleur de téléphone ne vide pas ses gains.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Handlers;

use App\Modules\Identity\Services\Contact;
use App\Modules\Shops\Commands\AddPayoutAccount;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Services\ShopAccess;
use App\Modules\Shops\Services\ShopReviews;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

final class AddPayoutAccountHandler implements CommandHandler
{
    public function __construct(private readonly Settings $settings, private readonly ShopReviews $reviews, private readonly ShopAccess $access) {}

    /** @param  AddPayoutAccount  $command */
    public function handle(Command $command): PayoutAccount
    {
        $contact = Contact::parse($command->phone, 'phone');
        if ($contact->isEmail) {
            throw ApiException::field('phone', 'Écrivez un numéro Mobile Money.');
        }

        return DB::transaction(function () use ($command, $contact): PayoutAccount {
            $shop = $command->shop;
            DB::table('shops')->where('id', $shop->id)->lockForUpdate()->first();
            $isFirst = PayoutAccount::query()->where('shop_id', $shop->id)->doesntExist();
            PayoutAccount::query()->where('shop_id', $shop->id)->update(['is_default' => false]);
            $account = PayoutAccount::query()->create([
                'shop_id' => $shop->id, 'network' => $command->network, 'phone_encrypted' => $contact->value, 'phone_last4' => substr($contact->value, -4),
                'holder_name' => $command->holderName, 'is_default' => true,
                'usable_from' => $isFirst ? now() : now()->addHours($this->settings->int('payout_account_wait_hours')),
            ]);
            if (! $isFirst) {
                $this->access->tell($shop, 'payout_changed', ['last4' => $account->phone_last4, 'hours' => $this->settings->int('payout_account_wait_hours')]);
            }
            $this->reviews->submit($shop);

            return $account;
        });
    }
}
