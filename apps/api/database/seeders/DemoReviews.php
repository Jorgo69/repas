<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 10:07
 *
 * @ Description: Avis inventés des vendeuses d'essai, sur une vente passée. Jamais en ligne.
 */

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Sales\Models\Sale;
use App\Modules\Shops\Models\Shop;
use App\Modules\Trust\Models\Rating;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DemoReviews
{
    /** Boutique, puis ses avis : prénom, note, texte. « Délices de Calavi » n'en a aucun, comme une nouvelle. */
    private const array REVIEWS = [
        'Chez Afi' => [['Mariam', 5, 'Atassi bien chaud, comme à la maison.'], ['Yao', 5, null], ['Prisca', 4, 'Très bon, un peu en retard.'], ['Romaric', 5, 'Portion généreuse.']],
        'Maman Bénédicte' => [['Fifamè', 5, 'L’igname pilée est parfaite.'], ['Boris', 4, null], ['Nadège', 5, 'Je recommande.']],
        'La Table de Rachelle' => [['Serge', 4, 'Bon poisson.'], ['Inès', 4, null]],
        'Cuisine Sika' => [['Aïcha', 5, 'La sauce tchayo, un régal.'], ['Gildas', 5, null], ['Estelle', 4, 'Bien emballé.']],
    ];

    /** Crée la vente passée, ses commandes livrées et leurs avis. */
    public static function of(Shop $shop): void
    {
        $reviews = self::REVIEWS[$shop->name] ?? [];
        if ($reviews === []) {
            return;
        }
        $day = now()->subDays(7)->setTime(11, 0);
        $sale = Sale::query()->create(['shop_id' => $shop->id, 'slug' => "{$shop->slug}-passee", 'opens_at' => $day->copy()->subDays(4), 'opened_at' => $day->copy()->subDays(4), 'closes_at' => $day->copy()->subDay(), 'allows_pickup' => true, 'allows_delivery' => false, 'status' => 'done']);
        $slot = $sale->slots()->create(['starts_at' => $day, 'ends_at' => $day->copy()->addHours(3)]);
        $device = (string) Str::uuid7();
        DB::table('devices')->insert(['id' => $device, 'last_seen_at' => $day, 'created_at' => $day, 'updated_at' => $day]);
        foreach ($reviews as $rank => [$name, $score, $comment]) {
            $order = (string) Str::uuid7();
            DB::table('orders')->insert([
                'id' => $order, 'reference' => 'ESSAI-'.Str::upper(Str::random(8)), 'sale_id' => $sale->id, 'slot_id' => $slot->id, 'device_id' => $device, 'tracking_token_hash' => hash('sha256', $order), 'handover_code_encrypted' => 'essai',
                'customer_name' => $name, 'customer_phone' => "+229019900000{$rank}", 'mode' => 'pickup', 'dishes_amount' => 1000, 'delivery_amount' => 0, 'payment_fee_amount' => 0, 'total_amount' => 1000, 'commission_amount' => 0, 'shop_amount' => 1000,
                'rules' => '{}', 'status' => 'delivered', 'delivered_at' => $day->copy()->addHour(), 'paid_at' => $day->copy()->subDays(2), 'created_at' => $day->copy()->subDays(2), 'updated_at' => $day,
            ]);
            Rating::query()->create(['order_id' => $order, 'shop_id' => $shop->id, 'score' => $score, 'comment' => $comment, 'is_hidden' => false, 'created_at' => $day->copy()->addDay()]);
        }
    }
}
