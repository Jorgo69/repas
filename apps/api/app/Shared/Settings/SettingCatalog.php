<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: La liste des réglages du métier, avec leur valeur de départ, leur nom affiché et leurs limites (décision 10).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Shared\Settings;

final class SettingCatalog
{
    /**
     * Chaque réglage : groupe, nom, valeur de départ, règle de validation, unité.
     *
     * @return array<string, array{group: string, label: string, default: int|string, rule: string, unit: string}>
     */
    public static function all(): array
    {
        $int = static fn (string $group, string $label, int $default, int $min, int $max, string $unit): array => ['group' => $group, 'label' => $label, 'default' => $default, 'rule' => "integer|between:{$min},{$max}", 'unit' => $unit];

        return [
            'app_name' => ['group' => 'Application', 'label' => 'Nom affiché', 'default' => 'Wadu', 'rule' => 'string|max:40', 'unit' => ''],
            'terms_version' => ['group' => 'Application', 'label' => 'Version des conditions', 'default' => '2027-01', 'rule' => 'string|max:20', 'unit' => ''],
            // Taux en points de base : 1000 = 10 %
            'commission_rate_bp' => $int('Argent', 'Commission sur les plats', 1000, 0, 5000, 'pb'),
            'delivery_commission_rate_bp' => $int('Argent', 'Commission sur la livraison', 0, 0, 5000, 'pb'),
            'payment_fee_rate_bp' => $int('Argent', 'Frais de paiement', 400, 0, 1000, 'pb'),
            'withdrawal_min_amount' => $int('Argent', 'Retrait minimum', 2000, 100, 1000000, 'F'),
            'withdrawal_fee_amount' => $int('Argent', 'Frais d’envoi d’un retrait', 100, 0, 10000, 'F'),
            'refund_send_fee_amount' => $int('Argent', 'Frais d’envoi d’un remboursement, au client', 0, 0, 10000, 'F'),
            'withdrawal_hours' => $int('Argent', 'Délai annoncé pour un retrait', 24, 1, 168, 'h'),
            'payout_account_wait_hours' => $int('Argent', 'Attente après un nouveau numéro de retrait', 24, 0, 168, 'h'),
            'reservation_minutes' => $int('Commandes', 'Durée d’une réservation', 10, 3, 60, 'min'),
            'private_reservation_minutes' => $int('Commandes', 'Temps pour payer une commande saisie par la vendeuse', 120, 15, 1440, 'min'),
            'min_order_minutes' => $int('Commandes', 'Temps minimum entre la fermeture et la première remise', 60, 0, 1440, 'min'),
            'date_answer_hours' => $int('Commandes', 'Délai de réponse à une nouvelle date', 12, 1, 72, 'h'),
            'auto_release_hours' => $int('Commandes', 'Livraison déclarée sans code : attente avant de libérer l’argent', 24, 0, 168, 'h'),
            'claim_hours' => $int('Confiance', 'Délai pour signaler un problème', 24, 1, 168, 'h'),
            'claim_days' => $int('Confiance', 'Réclamation possible après la remise', 21, 1, 90, 'j'),
            'claim_answer_hours' => $int('Confiance', 'Délai de réponse de la vendeuse', 12, 1, 72, 'h'),
            'help_answer_hours' => $int('Confiance', 'Délai de réponse annoncé pour l’aide', 4, 1, 72, 'h'),
            'reports_before_hiding' => $int('Confiance', 'Signalements avant de masquer', 3, 1, 50, ''),
            'photo_max_mb' => $int('Contenus', 'Poids maximum d’une photo', 5, 1, 20, 'Mo'),
            'nudity_hold_score' => $int('Contenus', 'Doute de nudité à partir duquel l’équipe vérifie', 75, 1, 100, ''),
            'contact_attempts_before_alert' => $int('Contenus', 'Essais de coordonnées en 24 h avant de prévenir l’équipe', 3, 1, 50, ''),
            'gps_keep_days' => $int('Données', 'Garde des positions après la remise', 30, 1, 365, 'j'),
            'request_key_hours' => $int('Données', 'Garde des clés « une seule fois »', 48, 24, 168, 'h'),
        ];
    }
}
