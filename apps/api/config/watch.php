<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Veille technique : sauvegardes.
 */

declare(strict_types=1);

return [
    // Actif en ligne ; inutile sur un poste
    'backups' => (bool) env('BACKUPS_ENABLED', false),
    // Place libre sur le disque, en dessous de laquelle on prévient
    'min_free_percent' => (int) env('MIN_FREE_PERCENT', 15),
    // Sans elle, aucune copie ne se relit : à garder aussi hors du serveur
    'backup_key' => env('BACKUP_KEY'),
];
