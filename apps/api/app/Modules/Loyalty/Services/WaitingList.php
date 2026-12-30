<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: « Prévenez-moi » : un plat épuisé dont une portion se libère. Le premier qui paie l'obtient.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Sales\Models\SaleDish;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class WaitingList
{
    public function __construct(private readonly Follows $follows, private readonly Messenger $messenger) {}

    /**
     * Attend une portion.
     *
     * @throws ApiException 409 vente fermée, ou il en reste
     */
    public function join(string $saleDishId, string $email): void
    {
        $email = $this->follows->email($email);
        $line = SaleDish::query()->with('sale.shop')->findOrFail($saleDishId);
        if (! $line->sale->takesOrders()) {
            throw new ApiException(ErrorCode::SaleClosed);
        }
        if ($line->left() > 0) {
            throw new ApiException(ErrorCode::ChangedMeanwhile, 'Il en reste. Commandez-le maintenant.');
        }
        // Déjà prévenu et trop tard : il attend de nouveau
        DB::table('waiting_list')->upsert(['id' => (string) Str::uuid7(), 'sale_dish_id' => $line->id, 'email' => $email, 'notified_at' => null, 'created_at' => now(), 'updated_at' => now()], ['sale_dish_id', 'email'], ['notified_at', 'updated_at']);
    }

    /** Chaque minute : prévient dès qu'une portion est libre, quelle qu'en soit la raison (annulation, non payé, portions ajoutées). */
    public function tick(): void
    {
        $free = SaleDish::query()->with(['dish', 'sale.shop'])->whereColumn('taken_quantity', '<', 'max_quantity')
            ->whereExists(static fn ($query) => $query->selectRaw('1')->from('waiting_list')->whereColumn('sale_dish_id', 'sale_dishes.id')->whereNull('notified_at'))->limit(200)->get();
        foreach ($free as $line) {
            if (! $line->sale->takesOrders()) {
                continue;
            }
            $data = ['dish' => $line->dish->name, 'shop' => $line->sale->shop->name, 'url' => config('app.web_url').'/vente/'.$line->sale->slug];
            DB::transaction(function () use ($line, $data): void {
                $waiting = DB::table('waiting_list')->where('sale_dish_id', $line->id)->whereNull('notified_at')->lockForUpdate()->get();
                DB::table('waiting_list')->whereIn('id', $waiting->pluck('id'))->update(['notified_at' => now(), 'updated_at' => now()]);
                foreach ($waiting as $one) {
                    $this->messenger->send($one->email, 'dish_back', $data, $one->id.':'.now()->timestamp);
                }
            });
        }
    }
}
