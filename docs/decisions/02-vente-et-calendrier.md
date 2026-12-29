# 02. La vente et le calendrier du vendeur

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** régler les dates plat par plat obligerait le vendeur à tout refaire chaque semaine.

**Décision :** le vendeur prépare ses plats une fois, puis ouvre des **ventes**. Une vente regroupe :
- les plats proposés et leur quantité maximale ;
- la période de commande, avec une heure limite ;
- les jours et heures de livraison ;
- la répétition : une seule fois ou chaque semaine ([décision 18](18-semaine-type.md)).

Règles :
- Chaque vente a son lien à partager.
- Le client ne peut choisir que les jours prévus.
- La vente se ferme seule à l'heure limite ; un plat est « épuisé » quand son maximum est atteint.
- « Maintenant » est une vente ouverte et servie le jour même, que le vendeur peut mettre en pause.
- Le vendeur voit le total à cuisiner, par plat et par options.

**Imprévus :** le vendeur peut annuler ou proposer une autre date, jamais déplacer la livraison sans l'accord du client. Si le client refuse, sa commande est annulée, et remboursée s'il a déjà payé.

**Raison :** c'est ce que le vendeur fait déjà avec un statut WhatsApp.

**Option écartée :** des dates réglées sur chaque plat.

**Impact :** le « quand » de la [décision 01](01-commander-et-pre-commander.md) est porté par la vente, pas par le plat. Le remboursement dépend du sujet paiement.
