<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Relit le panier envoyé : plats, choix et prix viennent toujours de chez nous.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use App\Shared\Errors\ApiException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type CartLine array{sale_dish_id: string, dish_name: string, unit_price: int, quantity: int, options: list<array{option_id: string, group_name: string, option_name: string, extra_price: int}>}
 */
final class Cart
{
    /**
     * @param  list<array{sale_dish_id: string, quantity: int, option_ids?: list<string>}>  $items
     * @return list<CartLine>
     *
     * @throws ApiException 422 plat ou choix impossible
     */
    public function read(Sale $sale, array $items): array
    {
        $dishes = SaleDish::query()->with('dish.groups.options')->where('sale_id', $sale->id)->get()->keyBy('id');
        $soldOut = DB::table('sale_sold_out_options')->where('sale_id', $sale->id)->pluck('option_id')->flip();
        $lines = [];
        foreach ($items as $i => $item) {
            $line = $dishes->get($item['sale_dish_id']);
            if ($line === null || $line->dish->status->value !== 'active') {
                throw ApiException::field("items.{$i}.sale_dish_id", 'Ce plat n’est plus dans cette vente.');
            }
            $options = $this->options($line, $item['option_ids'] ?? [], $soldOut, $i);
            $lines[] = ['sale_dish_id' => $line->id, 'dish_name' => $line->dish->name, 'unit_price' => $line->price + array_sum(array_column($options, 'extra_price')), 'quantity' => $item['quantity'], 'options' => $options];
        }

        return $lines;
    }

    /**
     * Vérifie les choix d'un plat.
     *
     * @param  list<string>  $ids
     * @param  Collection<string, int>  $soldOut  choix épuisés
     * @return list<array{option_id: string, group_name: string, option_name: string, extra_price: int}>
     *
     * @throws ApiException 422 choix manquant, épuisé ou retiré
     */
    public function options(SaleDish $line, array $ids, Collection $soldOut, int $i): array
    {
        $wanted = array_flip($ids);
        $options = [];
        foreach ($line->dish->groups as $group) {
            $count = 0;
            foreach ($group->options as $option) {
                if (! isset($wanted[$option->id])) {
                    continue;
                }
                if ($soldOut->has($option->id)) {
                    throw ApiException::field("items.{$i}.option_ids", "« {$option->name} » est épuisé.");
                }
                $count++;
                unset($wanted[$option->id]);
                $options[] = ['option_id' => $option->id, 'group_name' => $group->name, 'option_name' => $option->name, 'extra_price' => $option->extra_price];
            }
            if ($count < $group->min_choices || $count > $group->max_choices) {
                throw ApiException::field("items.{$i}.option_ids", $count < $group->min_choices ? "Choisissez « {$group->name} »." : "« {$group->name} » : {$group->max_choices} choix au plus.");
            }
        }
        // Un choix retiré par la vendeuse pendant que le client composait
        if ($wanted !== []) {
            throw ApiException::field("items.{$i}.option_ids", 'Un de vos choix n’existe plus. Vérifiez votre plat.');
        }

        return $options;
    }
}
