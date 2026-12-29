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
 * @ Modified time: Mardi 29 Décembre 2026 23:45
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
    'order_paid' => ['title' => 'Commande :reference payée', 'text' => 'Votre commande chez :shop est payée. Suivez-la ici : votre code de remise y est. Gardez ce lien pour vous.', 'action' => 'Suivre ma commande'],
    'order_new' => ['title' => 'Nouvelle commande payée', 'text' => 'On vous a commandé : :summary.', 'action' => 'Voir ma vente'],
    'order_on_the_way' => ['title' => 'Votre plat arrive', 'text' => 'Votre commande chez :shop est en route. Préparez votre code de remise.', 'action' => 'Voir mon code'],
    'order_ready' => ['title' => 'Votre plat est prêt', 'text' => 'Venez chercher votre commande chez :shop, avec votre code de remise.', 'action' => 'Voir l’adresse et mon code'],
    'order_absent' => ['title' => 'Nous ne vous avons pas trouvé', 'text' => 'Le livreur est passé pour la commande :reference et vous étiez absent. Ce n’est pas vrai ? Dites-le ici.', 'action' => 'Voir ma commande'],
    'position_wanted' => ['title' => 'Le livreur vous cherche', 'text' => 'Ouvrez ce lien chez vous et touchez « Je suis ici » : le livreur trouvera la commande :reference plus vite.', 'action' => 'Donner ma position'],
    'delivery_problem' => ['title' => 'Un problème de livraison', 'text' => ':courier n’a pas pu livrer :name (:reference).', 'action' => 'Voir la commande'],
    'call_wanted' => ['title' => ':name veut vous parler', 'text' => ':name demande que vous l’appeliez pour la commande :reference.', 'action' => 'Voir son numéro'],
    'orders_left' => ['title' => 'Des plats ne sont pas remis', 'text' => 'Il reste :count commande(s) sans remise. Entrez le code des clients, ou dites ce qui s’est passé.', 'action' => 'Voir les commandes'],
    'withdrawal_sent' => ['title' => 'Votre argent est envoyé', 'text' => 'Nous avons envoyé :amount F au numéro qui finit par :last4. La preuve est dans « Mes gains ».', 'action' => 'Voir mes gains'],
    'withdrawal_failed' => ['title' => 'Envoi impossible', 'text' => 'Votre argent n’a pas pu partir : :reason La somme est de nouveau disponible.', 'action' => 'Voir mes gains'],
    'refund_sent' => ['title' => 'Vous êtes remboursé', 'text' => 'Nous vous avons envoyé :amount F pour la commande :reference.', 'action' => 'Voir ma commande'],
    'payment_to_return' => ['title' => 'Nous vous rendons votre argent', 'text' => 'Votre paiement de :amount F pour la commande :reference ne peut pas être servi. Notre équipe vous le rend, sans frais.', 'action' => 'Voir'],
];
