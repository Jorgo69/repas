<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Demande : passer une commande.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Orders\Commands;

use App\Shared\Bus\Command;

final readonly class PlaceOrder implements Command
{
    /**
     * @param  list<array{sale_dish_id: string, quantity: int, option_ids?: list<string>}>  $items
     * @param  array{description?: string|null, landmark_id?: string|null, latitude?: float|null, longitude?: float|null}  $place
     * @param  array{name: string, phone: string, email?: string|null}  $customer
     * @param  array{name: string, phone: string}|null  $receiver
     * @param  string|null  $userId  personne connectée ; la vendeuse si elle saisit pour un client
     * @param  bool  $byShop  commande reçue en privé
     * @param  int|null  $expectedTotal  total montré au client ; s'il a changé, on le lui redemande
     */
    public function __construct(public string $saleSlug, public string $slotId, public array $items, public string $mode, public array $place, public array $customer, public ?array $receiver, public ?int $expectedTotal, public ?string $userId, public bool $byShop = false) {}
}
