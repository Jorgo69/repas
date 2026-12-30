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
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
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
    'follow_confirm' => ['title' => 'Suivre :shop ?', 'text' => 'Touchez le bouton pour recevoir un email à chaque nouvelle vente de :shop. Ce n’est pas vous ? Ne faites rien.', 'action' => 'Oui, je veux suivre'],
    'sale_opened' => ['title' => ':shop ouvre sa vente', 'text' => 'Au menu : :dishes. Commandez avant :before.', 'action' => 'Voir les plats'],
    'dish_back' => ['title' => '« :dish » est de retour', 'text' => 'Une portion se libère chez :shop. Le premier qui paie l’obtient.', 'action' => 'Commander'],
    'order_to_pay' => ['title' => 'Votre commande chez :shop', 'text' => ':shop a noté votre commande : :summary. Total :amount F, à payer avant :before.', 'action' => 'Vérifier et payer'],
    'system_alert' => ['title' => 'Panne : :label', 'text' => ':label a un problème. :detail', 'action' => 'Voir l’état'],
    'order_paid' => ['title' => 'Commande :reference payée', 'text' => 'Votre commande chez :shop est payée. Suivez-la ici : votre code de remise y est. Gardez ce lien pour vous.', 'action' => 'Suivre ma commande'],
    'order_new' => ['title' => 'Nouvelle commande payée', 'text' => 'On vous a commandé : :summary.', 'action' => 'Voir ma vente'],
    'order_on_the_way' => ['title' => 'Votre plat arrive', 'text' => 'Votre commande chez :shop est en route. Préparez votre code de remise.', 'action' => 'Voir mon code'],
    'order_ready' => ['title' => 'Votre plat est prêt', 'text' => 'Venez chercher votre commande chez :shop, avec votre code de remise.', 'action' => 'Voir l’adresse et mon code'],
    'order_absent' => ['title' => 'Nous ne vous avons pas trouvé', 'text' => 'Le livreur est passé pour la commande :reference et vous étiez absent. Ce n’est pas vrai ? Dites-le ici.', 'action' => 'Voir ma commande'],
    'position_wanted' => ['title' => 'Le livreur vous cherche', 'text' => 'Ouvrez ce lien chez vous et touchez « Je suis ici » : le livreur trouvera la commande :reference plus vite.', 'action' => 'Donner ma position'],
    'delivery_problem' => ['title' => 'Un problème de livraison', 'text' => ':courier n’a pas pu livrer :name (:reference).', 'action' => 'Voir la commande'],
    'call_wanted' => ['title' => ':name veut vous parler', 'text' => ':name demande que vous l’appeliez pour la commande :reference.', 'action' => 'Voir son numéro'],
    'orders_left' => ['title' => 'Des plats ne sont pas remis', 'text' => 'Il reste :count commande(s) sans remise. Entrez le code des clients, ou dites ce qui s’est passé.', 'action' => 'Voir les commandes'],
    'order_cancelled' => ['title' => 'Commande :reference annulée', 'text' => 'Notre équipe vous rend :amount F sur le numéro de la commande.', 'action' => 'Suivre le remboursement'],
    'order_cancelled_why' => ['title' => 'Votre commande :reference est annulée', 'text' => 'Raison : :reason Notre équipe vous rend :amount F sur le numéro de la commande.', 'action' => 'Suivre le remboursement'],
    'order_dropped' => ['title' => 'Une commande annulée', 'text' => ':name a annulé sa commande :reference (:summary). Ne la préparez pas.', 'action' => 'Voir les commandes'],
    'date_change' => ['title' => ':shop propose une autre date', 'text' => 'Nouvelle date : :when. Acceptez, ou refusez et récupérez tout votre argent. Sans réponse avant :before, nous vous remboursons.', 'action' => 'Répondre'],
    'claim_new' => ['title' => 'Un client a un problème', 'text' => ':name signale un problème sur la commande :reference. Répondez dans les :hours h, sinon notre équipe décide.', 'action' => 'Répondre'],
    'claim_refund' => ['title' => 'Votre demande est acceptée', 'text' => 'Notre équipe vous rend :amount F pour la commande :reference.', 'action' => 'Voir ma commande'],
    'claim_refund_shop' => ['title' => 'Un client est remboursé', 'text' => ':amount F sont rendus au client pour la commande :reference, et retenus sur vos gains, sans commission sur cette somme.', 'action' => 'Voir'],
    'claim_new_dish' => ['title' => 'Un autre plat vous est dû', 'text' => 'La vendeuse vous doit un autre plat pour la commande :reference. Elle vous appelle.', 'action' => 'Voir ma commande'],
    'claim_new_dish_shop' => ['title' => 'Un autre plat à donner', 'text' => 'Vous devez un autre plat pour la commande :reference. Appelez votre client pour fixer le moment.', 'action' => 'Voir'],
    'claim_refused' => ['title' => 'Votre demande est refusée', 'text' => 'Commande :reference : :reason', 'action' => 'Voir ma commande'],
    'claim_refused_shop' => ['title' => 'Problème réglé', 'text' => 'La demande du client sur la commande :reference est refusée : :reason', 'action' => 'Voir'],
    'help_answer' => ['title' => 'Notre réponse', 'text' => ':answer'],
    'withdrawal_sent' => ['title' => 'Votre argent est envoyé', 'text' => 'Nous avons envoyé :amount F au numéro qui finit par :last4. La preuve est dans « Mes gains ».', 'action' => 'Voir mes gains'],
    'withdrawal_failed' => ['title' => 'Envoi impossible', 'text' => 'Votre argent n’a pas pu partir : :reason La somme est de nouveau disponible.', 'action' => 'Voir mes gains'],
    'refund_sent' => ['title' => 'Vous êtes remboursé', 'text' => 'Nous vous avons envoyé :amount F pour la commande :reference.', 'action' => 'Voir ma commande'],
    'payment_to_return' => ['title' => 'Nous vous rendons votre argent', 'text' => 'Votre paiement de :amount F pour la commande :reference ne peut pas être servi. Notre équipe vous le rend, sans frais.', 'action' => 'Voir'],
];
