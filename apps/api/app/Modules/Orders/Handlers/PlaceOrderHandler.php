<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Vérifie tout, réserve les portions et crée la commande : ensemble, ou pas du tout.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Handlers;

use App\Modules\Identity\Services\Consents;
use App\Modules\Identity\Services\Contact;
use App\Modules\Orders\Commands\PlaceOrder;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Services\Amounts;
use App\Modules\Orders\Services\Cart;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\Portions;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Services\Distance;
use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Services\DeliveryPrices;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PlaceOrderHandler implements CommandHandler
{
    /** Réservations non payées à la fois, par numéro : personne ne bloque tout le stock sans payer. */
    private const UNPAID_AT_ONCE = 2;

    public function __construct(
        private readonly Cart $cart, private readonly Amounts $amounts, private readonly Portions $portions, private readonly OrderSteps $steps,
        private readonly TrackingLink $links, private readonly DeliveryPrices $prices, private readonly Consents $consents, private readonly Settings $settings,
    ) {}

    /**
     * @param  PlaceOrder  $command
     *
     * @throws ApiException 409 épuisé, vente fermée ou total changé ; 422 saisie, distance ou maximum par personne
     */
    public function handle(Command $command): Order
    {
        $phone = $this->phone($command->customer['phone'], 'customer.phone');
        $email = ($command->customer['email'] ?? null) ? Contact::parse($command->customer['email'], 'customer.email')->value : null;
        $receiver = $command->receiver === null ? [] : ['receiver_name' => trim($command->receiver['name']), 'receiver_phone' => $this->phone($command->receiver['phone'], 'receiver.phone')];

        return DB::transaction(function () use ($command, $phone, $email, $receiver): Order {
            // Partagé : les commandes avancent ensemble, mais une annulation de la vente attend
            $sale = Sale::query()->with('shop.landmark')->where('slug', $command->saleSlug)->sharedLock()->first() ?? throw new ApiException(ErrorCode::NotFound);
            if (! $sale->takesOrders()) {
                throw new ApiException(ErrorCode::SaleClosed);
            }
            $slot = $sale->slots()->find($command->slotId) ?? throw ApiException::field('slot_id', 'Choisissez un jour proposé.');
            $place = $this->place($sale, $command);
            $lines = $this->cart->read($sale, $command->items);
            $dishes = array_sum(array_map(static fn (array $line): int => $line['unit_price'] * $line['quantity'], $lines));
            $amounts = $this->amounts->of($dishes, $place['price']);
            if ($command->expectedTotal !== null && $command->expectedTotal !== $amounts['total_amount']) {
                throw new ApiException(ErrorCode::ChangedMeanwhile, 'Le prix vient de changer. Vérifiez le nouveau total.', ['expected_total' => (string) $amounts['total_amount']]);
            }
            $this->limitUnpaid($phone);
            $this->portions->checkLimit($lines, $phone);
            $this->portions->take($lines);

            $order = new Order(['id' => $id = (string) Str::uuid7()]);
            $this->steps->move($order, OrderStatus::ToPay, 'customer', $command->userId, null, [
                ...$amounts, ...$place['values'], ...$receiver,
                'reference' => sprintf('WD-%s-%06d', now()->format('Y'), DB::selectOne("SELECT nextval('order_numbers') AS n")->n), 'sale_id' => $sale->id, 'slot_id' => $slot->id, 'user_id' => $command->userId,
                'device_id' => Context::get('device_id'), 'tracking_token_hash' => $this->links->hash($this->links->token($id)), 'handover_code_encrypted' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                'customer_name' => trim($command->customer['name']), 'customer_phone' => $phone, 'customer_email' => $email, 'mode' => $command->mode, 'reserved_until' => now()->addMinutes($this->settings->int('reservation_minutes')),
            ]);
            $this->writeItems($order, $lines);
            $this->consents->accept('client_terms', $command->userId, $order->id);

            return $order->setRelation('sale', $sale)->setRelation('slot', $slot);
        });
    }

    /**
     * Lieu et prix de la livraison.
     *
     * @return array{price: int, values: array<string, mixed>}
     */
    private function place(Sale $sale, PlaceOrder $command): array
    {
        if ($command->mode === 'pickup') {
            return $sale->allows_pickup ? ['price' => 0, 'values' => []] : throw ApiException::field('mode', 'Cette vente ne propose que la livraison.');
        }
        $from = $this->prices->origin($sale->shop);
        if (! $sale->allows_delivery || $from === null) {
            throw ApiException::field('mode', 'Cette vente ne propose que le retrait.');
        }
        $place = $command->place;
        $landmark = isset($place['landmark_id']) ? Landmark::query()->where('is_active', true)->find($place['landmark_id']) : null;
        // Le GPS passe avant le repère : il est plus juste
        $to = isset($place['latitude'], $place['longitude']) ? [(float) $place['latitude'], (float) $place['longitude']] : ($landmark === null ? null : [$landmark->latitude, $landmark->longitude]);
        if ($to === null) {
            throw ApiException::field('place.landmark_id', 'Donnez votre position ou un repère proche.');
        }
        $meters = Distance::meters($from[0], $from[1], $to[0], $to[1]);
        $price = $this->prices->price($sale->shop, $meters) ?? throw new ApiException(ErrorCode::TooFar);

        return ['price' => $price, 'values' => ['place_description' => trim((string) ($place['description'] ?? '')), 'landmark_id' => $landmark?->id, 'latitude' => $place['latitude'] ?? null, 'longitude' => $place['longitude'] ?? null, 'distance_m' => $meters]];
    }

    /** Refuse une troisième réservation non payée. Verrou par numéro : deux envois ensemble se comptent. */
    private function limitUnpaid(string $phone): void
    {
        DB::select('select pg_advisory_xact_lock(hashtextextended(?, 2))', [$phone]);
        if (Order::query()->where('customer_phone', $phone)->where('status', OrderStatus::ToPay)->where('reserved_until', '>', now())->count() >= self::UNPAID_AT_ONCE) {
            throw new ApiException(ErrorCode::SlowDown, 'Vous avez déjà deux commandes à payer. Payez-les, ou attendez quelques minutes.');
        }
    }

    /** @param  list<array{sale_dish_id: string, dish_name: string, unit_price: int, quantity: int, options: list<array{option_id: string, group_name: string, option_name: string, extra_price: int}>}>  $lines */
    private function writeItems(Order $order, array $lines): void
    {
        foreach ($lines as $position => $line) {
            $options = $line['options'];
            unset($line['options']);
            /** @var OrderItem $item */
            $item = $order->items()->create([...$line, 'position' => $position]);
            $item->options()->createMany($options);
        }
    }

    /** Numéro au format international ; un email est refusé ici. */
    private function phone(string $text, string $field): string
    {
        $contact = Contact::parse($text, $field);

        return $contact->isEmail ? throw ApiException::field($field, 'Donnez un numéro de téléphone.') : $contact->value;
    }
}
