<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Enregistre une vente. Une fois ouverte, seuls ses plats, prix et quantités changent.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Handlers;

use App\Modules\Sales\Commands\SaveSale;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\SaleBuilder;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class SaveSaleHandler implements CommandHandler
{
    public function __construct(private readonly SaleBuilder $builder) {}

    /**
     * @param  SaveSale  $command
     *
     * @throws ApiException 404 vente d'une autre, 409 vente finie ou dates figées, 422 plats ou dates refusés
     */
    public function handle(Command $command): Sale
    {
        return DB::transaction(function () use ($command): Sale {
            $sale = $command->saleId === null
                ? new Sale(['shop_id' => $command->shop->id, 'slug' => $this->builder->slug($command->shop), 'status' => SaleStatus::Ready])
                : Sale::query()->where('shop_id', $command->shop->id)->lockForUpdate()->findOrFail($command->saleId);
            $values = $command->values;
            if ($sale->exists && ! $sale->isUpcoming()) {
                // Des clients ont vu ces dates : elles ne bougent plus
                if ($values !== null || ! in_array($sale->status, [SaleStatus::Open, SaleStatus::Paused], true)) {
                    throw new ApiException(ErrorCode::WrongStep, 'Cette vente est déjà ouverte : seuls ses plats peuvent changer.');
                }
            }
            $this->builder->check($command->shop, $command->dishes, $values['allows_pickup'] ?? $sale->allows_pickup, $values['allows_delivery'] ?? $sale->allows_delivery);
            if ($values !== null) {
                if ($values['closes_at']->isPast()) {
                    throw ApiException::field('closes_at', 'Choisissez une heure à venir.');
                }
                $this->builder->checkDates($values['opens_at'], $values['closes_at'], $command->slots);
                $sale->fill([...$values, 'status' => SaleStatus::Ready]);
            }
            $sale->fill(['is_custom' => $sale->weekly_plan_id !== null])->save();
            $this->builder->writeDishes($sale, $command->dishes);
            if ($values !== null) {
                $this->builder->writeSlots($sale, $command->slots);
            }

            return $sale;
        });
    }
}
