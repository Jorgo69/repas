<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Écrit à chaque abonné quand une vente ouvre. Une fois par vente, même si la tâche est relancée.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Jobs;

use App\Modules\Loyalty\Services\Follows;
use App\Modules\Messages\Services\Messenger;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\Calendar;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class TellFollowers implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> attente en secondes avant chaque nouvel essai */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(private readonly string $saleId) {}

    /** La clé vente + abonné garde un seul email, même après une reprise. */
    public function handle(Follows $follows, Messenger $messenger): void
    {
        $sale = Sale::query()->with(['shop', 'dishes.dish'])->find($this->saleId);
        if ($sale === null || ! $sale->takesOrders()) {
            return;
        }
        $data = ['shop' => $sale->shop->name, 'dishes' => $sale->dishes->map(static fn ($line): string => $line->dish->name)->implode(', '), 'before' => Calendar::say($sale->closes_at), 'url' => config('app.web_url').'/vente/'.$sale->slug];
        foreach ($follows->active($sale->shop_id)->orderBy('id')->lazyById(200) as $one) {
            $messenger->send($one->email, 'sale_opened', [...$data, 'stop_url' => $follows->stopUrl($one->id)], $sale->id.':'.$one->id);
        }
    }
}
