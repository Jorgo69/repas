<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Textes des messages envoyés : titre, phrase et nom du bouton.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:52
 */

declare(strict_types=1);

return [
    'login_code' => ['title' => ':code est votre code :app', 'text' => 'Votre code est :code. Il marche pendant 10 minutes. Ne le donnez à personne.'],
    'shop_approved' => ['title' => 'Votre compte est validé', 'text' => ':shop est prête. Vous pouvez ouvrir votre vente.', 'action' => 'Ouvrir ma boutique'],
    'shop_to_fix' => ['title' => 'Une correction à faire', 'text' => 'Votre compte :shop attend une correction : :reason', 'action' => 'Corriger'],
    'shop_refused' => ['title' => 'Compte non validé', 'text' => 'Nous ne pouvons pas valider :shop : :reason', 'action' => 'Voir'],
    'shop_suspended' => ['title' => 'Boutique suspendue', 'text' => ':shop n’est plus visible : :reason', 'action' => 'Voir'],
    'shop_restored' => ['title' => 'Boutique rouverte', 'text' => ':shop est de nouveau visible.', 'action' => 'Ouvrir ma boutique'],
    'payout_changed' => ['title' => 'Nouveau numéro de retrait', 'text' => 'Vos gains iront au numéro qui finit par :last4, utilisable dans :hours h. Ce n’est pas vous ? Dites-le-nous tout de suite.', 'action' => 'Vérifier'],
    'dish_hidden' => ['title' => 'Un plat est masqué', 'text' => '« :dish » n’est plus visible : :reason', 'action' => 'Voir mes plats'],
    'sale_tomorrow' => ['title' => 'Votre vente ouvre bientôt', 'text' => ':shop ouvre :when. Rien à faire : elle s’ouvre seule. Pas cette semaine ? Dites-le ici.', 'action' => 'Voir ma vente'],
    'plan_forgotten' => ['title' => 'Votre semaine est en pause', 'text' => 'Vos deux dernières ventes se sont ouvertes sans vous voir. Nous avons mis :shop en pause pour ne pas faire attendre vos clients.', 'action' => 'Reprendre'],
];
