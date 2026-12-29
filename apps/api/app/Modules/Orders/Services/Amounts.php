<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Calcule tout ce qui est dû, avec les réglages du moment, gardés ensuite sur la commande (décision 10).
 */

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Shared\Settings\Settings;

final class Amounts
{
    /** Un taux de 100 % s'écrit 10 000. */
    private const WHOLE = 10_000;

    /** Réglages figés sur chaque commande. */
    private const RULES = ['commission_rate_bp', 'delivery_commission_rate_bp', 'payment_fee_rate_bp', 'refund_send_fee_amount', 'auto_release_hours', 'claim_hours', 'claim_answer_hours'];

    public function __construct(private readonly Settings $settings) {}

    /**
     * @return array{dishes_amount: int, delivery_amount: int, payment_fee_amount: int, total_amount: int, commission_amount: int, shop_amount: int, rules: array<string, int>}
     */
    public function of(int $dishes, int $delivery): array
    {
        $rules = [];
        foreach (self::RULES as $rule) {
            $rules[$rule] = $this->settings->int($rule);
        }
        $fee = self::paymentFee($dishes + $delivery, $rules['payment_fee_rate_bp']);
        $commission = self::share($dishes, $rules['commission_rate_bp']) + self::share($delivery, $rules['delivery_commission_rate_bp']);

        return [
            'dishes_amount' => $dishes, 'delivery_amount' => $delivery, 'payment_fee_amount' => $fee, 'total_amount' => $dishes + $delivery + $fee,
            'commission_amount' => $commission, 'shop_amount' => $dishes + $delivery - $commission, 'rules' => $rules,
        ];
    }

    /**
     * Frais de paiement. L'agrégateur se sert sur le total débité : 4 % de 1 042 F, pour qu'il reste 1 000 F.
     */
    public static function paymentFee(int $amount, int $rateBp): int
    {
        return (int) round($amount * self::WHOLE / (self::WHOLE - $rateBp)) - $amount;
    }

    /** Part d'une somme, arrondie au franc le plus proche. */
    private static function share(int $amount, int $rateBp): int
    {
        return (int) round($amount * $rateBp / self::WHOLE);
    }
}
