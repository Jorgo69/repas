<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Confie des commandes à un livreur, retrouve son lien, le coupe.
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\CourierLink;
use App\Modules\Orders\Models\Order;
use App\Modules\Sales\Models\Sale;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Le livreur n'a pas de compte : son lien montre ses livraisons, rien d'autre, et s'éteint seul. */
final class CourierLinks
{
    /** Heures laissées après la fin du dernier créneau : une livraison finit parfois tard. */
    private const EXTRA_HOURS = 12;

    public function __construct(private readonly SecretLinks $secrets) {}

    /** Adresse à envoyer au livreur. */
    public function url(CourierLink $link): string
    {
        return config('app.web_url').'/livraisons/'.$this->secrets->token('livreur', $link->id);
    }

    /**
     * Crée le lien. Une commande déjà confiée passe au nouveau livreur.
     *
     * @param  list<string>  $orderIds
     */
    public function create(Sale $sale, string $name, ?string $phone, array $orderIds): CourierLink
    {
        $orders = Order::query()->with('slot')->where('sale_id', $sale->id)->where('mode', 'delivery')->whereKey($orderIds)->lockForUpdate()->get()
            ->filter(static fn (Order $order): bool => $order->status->isRunning());
        if ($orders->isEmpty() || $orders->count() !== count($orderIds)) {
            throw new ApiException(ErrorCode::ChangedMeanwhile);
        }
        /** @var CarbonImmutable $last */
        $last = $orders->max(static fn (Order $order) => $order->slot->ends_at);
        $id = (string) Str::uuid7();
        // Livraison en retard : le lien vit quand même quelques heures
        $link = CourierLink::query()->create(['id' => $id, 'sale_id' => $sale->id, 'courier_name' => trim($name), 'courier_phone' => $phone, 'token_hash' => $this->secrets->hash($this->secrets->token('livreur', $id)), 'expires_at' => $last->max(now())->addHours(self::EXTRA_HOURS)]);
        Order::query()->whereKey($orderIds)->update(['courier_link_id' => $link->id, 'delivery_problem' => null]);

        return $link;
    }

    /** Coupe le lien. Les commandes pas encore remises redeviennent libres. */
    public function revoke(CourierLink $link): void
    {
        $link->update(['revoked_at' => now()]);
        Order::query()->where('courier_link_id', $link->id)->whereNull('delivered_at')->update(['courier_link_id' => null]);
    }

    /** @throws ApiException 404 inconnu, 410 éteint ou coupé, 429 trop d'essais */
    public function find(string $token): CourierLink
    {
        $link = $this->secrets->find($token, static fn (string $hash) => CourierLink::query()->with('sale.shop')->where('token_hash', $hash)->first());
        if ($link->revoked_at !== null || $link->expires_at->isPast()) {
            throw new ApiException(ErrorCode::LinkExpired);
        }

        return $link;
    }

    /** @return list<string> étapes montrées au livreur */
    public static function shown(): array
    {
        return array_map(static fn (OrderStatus $status): string => $status->value, [OrderStatus::Paid, OrderStatus::Preparing, OrderStatus::OnTheWay, OrderStatus::Delivered, OrderStatus::CustomerAbsent]);
    }
}
