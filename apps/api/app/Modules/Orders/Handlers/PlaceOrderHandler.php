<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Vérifie tout, réserve les portions et crée la commande : ensemble, ou pas du tout.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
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
use App\Modules\Orders\Services\OrderPlace;
use App\Modules\Orders\Services\OrderSteps;
use App\Modules\Orders\Services\Portions;
use App\Modules\Orders\Services\TrackingLink;
use App\Modules\Sales\Models\Sale;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PlaceOrderHandler implements CommandHandler
{
    /** Réservations non payées à la fois, par numéro : personne ne bloque tout le stock sans payer. */
    private const UNPAID_AT_ONCE = 2;

    public function __construct(
        private readonly Cart $cart, private readonly Amounts $amounts, private readonly Portions $portions, private readonly OrderSteps $steps,
        private readonly TrackingLink $links, private readonly OrderPlace $places, private readonly Consents $consents, private readonly Settings $settings,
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
            $slot = $sale->slots()->where('is_closed', false)->find($command->slotId) ?? throw ApiException::field('slot_id', 'Choisissez un jour proposé.');
            $place = $this->place($sale, $command);
            $lines = $this->cart->read($sale, $command->items);
            $dishes = array_sum(array_map(static fn (array $line): int => $line['unit_price'] * $line['quantity'], $lines));
            $amounts = $this->amounts->of($dishes, $place['price']);
            if ($command->expectedTotal !== null && $command->expectedTotal !== $amounts['total_amount']) {
                throw new ApiException(ErrorCode::ChangedMeanwhile, 'Le prix vient de changer. Vérifiez le nouveau total.', ['expected_total' => (string) $amounts['total_amount']]);
            }
            $this->limitUnpaid($phone, $command->byShop);
            $this->portions->checkLimit($lines, $phone);
            $this->portions->take($lines);

            $order = new Order(['id' => $id = (string) Str::uuid7()]);
            $this->steps->move($order, OrderStatus::ToPay, $command->byShop ? 'shop' : 'customer', $command->userId, null, [
                ...$amounts, ...$place['values'], ...$receiver,
                'reference' => sprintf('WD-%s-%06d', now()->format('Y'), DB::selectOne("SELECT nextval('order_numbers') AS n")->n), 'sale_id' => $sale->id, 'slot_id' => $slot->id, 'user_id' => $command->byShop ? null : $command->userId, 'is_entered_by_shop' => $command->byShop,
                'device_id' => Context::get('device_id'), 'tracking_token_hash' => $this->links->hash($this->links->token($id)), 'handover_code_encrypted' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                'customer_name' => trim($command->customer['name']), 'customer_phone' => $phone, 'customer_email' => $email, 'mode' => $command->mode, 'reserved_until' => $this->heldUntil($sale, $command->byShop),
            ]);
            $this->writeItems($order, $lines);
            // Saisie par la vendeuse : c'est le client qui accepte, avant de payer
            if (! $command->byShop) {
                $this->consents->accept('client_terms', $command->userId, $order->id);
            }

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

        return $this->places->read($sale, $command->place);
    }

    /** Un client prévenu par message a plus de temps pour lire et payer, sans dépasser l'heure limite de la vente. */
    private function heldUntil(Sale $sale, bool $byShop): CarbonImmutable
    {
        $short = CarbonImmutable::now()->addMinutes($this->settings->int('reservation_minutes'));

        return $byShop ? $short->max($sale->closes_at->min(CarbonImmutable::now()->addMinutes($this->settings->int('private_reservation_minutes')))) : $short;
    }

    /** Refuse une troisième réservation non payée. Verrou par numéro : deux envois ensemble se comptent. */
    private function limitUnpaid(string $phone, bool $byShop): void
    {
        DB::select('select pg_advisory_xact_lock(hashtextextended(?, 2))', [$phone]);
        if (Order::query()->where('customer_phone', $phone)->where('status', OrderStatus::ToPay)->where('reserved_until', '>', now())->count() >= self::UNPAID_AT_ONCE) {
            throw new ApiException(ErrorCode::SlowDown, $byShop ? 'Ce client a déjà deux commandes à payer.' : 'Vous avez déjà deux commandes à payer. Payez-les, ou attendez quelques minutes.');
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
