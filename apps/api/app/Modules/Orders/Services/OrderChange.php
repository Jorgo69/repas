<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Le client change son lieu, son jour ou ses choix, au même prix, jusqu'à l'heure limite.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Sales\Models\SaleDish;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

/** Le total payé ne bouge jamais (décision 17). À appeler dans une transaction, commande verrouillée. */
final class OrderChange
{
    private const OTHER_PRICE = 'Ce changement n’a pas le même prix. Annulez cette commande, puis recommandez.';

    public function __construct(private readonly OrderSteps $steps, private readonly OrderPlace $places, private readonly Cart $cart) {}

    /**
     * @param  array{slot_id?: string|null, place?: array{description?: string|null, landmark_id?: string|null, latitude?: float|null, longitude?: float|null}|null, items?: list<array{id: string, option_ids?: list<string>}>|null}  $data
     *
     * @throws ApiException 409 trop tard, 422 choix impossible ou prix différent
     */
    public function change(Order $order, array $data): void
    {
        if (! $order->canBeChanged()) {
            throw new ApiException(ErrorCode::SaleClosed, 'Trop tard : cette commande ne se modifie plus.');
        }
        $before = $after = $values = [];
        if (isset($data['slot_id']) && $data['slot_id'] !== $order->slot_id) {
            $slot = $order->sale->slots()->where('is_closed', false)->find($data['slot_id']) ?? throw ApiException::field('slot_id', 'Choisissez un jour proposé.');
            $before['slot_id'] = $order->slot_id;
            $after['slot_id'] = $values['slot_id'] = $slot->id;
        }
        if (isset($data['place'])) {
            if ($order->mode !== 'delivery') {
                throw ApiException::field('place', 'Cette commande est à retirer.');
            }
            $place = $this->places->read($order->sale, $data['place']);
            if ($place['price'] !== $order->delivery_amount) {
                throw ApiException::field('place', "La livraison y coûte {$place['price']} F au lieu de {$order->delivery_amount} F. Annulez, puis recommandez.");
            }
            $before['place'] = $order->place_description;
            $after['place'] = $place['values']['place_description'];
            $values = [...$values, ...$place['values']];
        }
        foreach ($data['items'] ?? [] as $i => $item) {
            $line = $order->items->find($item['id']) ?? throw ApiException::field("items.{$i}.id", 'Ce plat n’est pas dans la commande.');
            [$old, $new] = $this->options($order, $line, $item['option_ids'] ?? [], $i);
            $before['options'][$line->dish_name] = $old;
            $after['options'][$line->dish_name] = $new;
        }
        if ($after !== []) {
            $this->steps->move($order, $order->status, 'customer', $order->user_id, null, $values, ['avant' => $before, 'apres' => $after]);
        }
    }

    /**
     * Remplace les choix d'un plat, si le prix reste le même.
     *
     * @param  list<string>  $ids
     * @return array{0: list<string>, 1: list<string>} anciens et nouveaux choix
     */
    private function options(Order $order, OrderItem $line, array $ids, int $position): array
    {
        $dish = SaleDish::query()->with('dish.groups.options')->findOrFail($line->sale_dish_id);
        $soldOut = DB::table('sale_sold_out_options')->where('sale_id', $order->sale_id)
            // Un choix déjà payé reste à lui, même s'il s'épuise ensuite
            ->whereNotIn('option_id', $line->options->pluck('option_id')->filter()->all())->pluck('option_id')->flip();
        $new = $this->cart->options($dish, $ids, $soldOut, $position);
        // Comparé à ses propres copies : la vendeuse a pu changer ses prix depuis
        $kept = $line->options->pluck('extra_price', 'option_id');
        $extra = array_sum(array_map(static fn (array $option): int => (int) ($kept[$option['option_id']] ?? $option['extra_price']), $new));
        if ($extra !== (int) $line->options->sum('extra_price')) {
            throw ApiException::field("items.{$position}.option_ids", self::OTHER_PRICE);
        }
        $old = array_values($line->options->pluck('option_name')->all());
        $line->options()->delete();
        $line->options()->createMany(array_map(static fn (array $option): array => [...$option, 'extra_price' => (int) ($kept[$option['option_id']] ?? $option['extra_price'])], $new));

        return [$old, array_column($new, 'option_name')];
    }
}
