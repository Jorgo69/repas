# 10. Le modèle économique, entièrement réglable

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** les taux et les frais changeront avec le temps ; aucun ne doit être figé dans le code.

**Décision :**
- Pas d'abonnement : une commission sur les plats livrés.
- **Tout est réglable dans le back-office**, sans toucher au code.
- **Chaque commande garde sa règle :** au paiement, elle enregistre les taux et les frais en vigueur, et les conserve jusqu'à la livraison, au retrait et au remboursement. Un changement ne vaut que pour les commandes suivantes.

**Réglages et valeurs de départ :**

| Réglage | Départ |
|---|---|
| Commission sur les plats | 10 % |
| Commission sur la livraison | 0 % |
| Frais de paiement | au client, affichés avant de payer ; taux à confirmer avec l'agrégateur |
| Frais d'envoi d'un retrait | au vendeur, affichés avant sa demande |
| Montant minimum d'un retrait | 2 000 F |
| Annulation par le client à temps | remboursé, sauf les frais de paiement |
| Frais d'envoi d'un remboursement | 0 F pour le client ; Jorgo décidera plus tard s'ils sont facturés |
| Faute du vendeur | client remboursé en totalité, frais retenus sur les gains du vendeur |

Les frais d'envoi et le minimum concernent un retrait, pas une commande : ils sont figés sur la demande de retrait.

**Raison :** passer de 10 % à 2 % ou 1 % ne doit jamais modifier une commande déjà payée.

**Option écartée :** des valeurs fixes.

**Impact :**
- Chaque changement de réglage garde sa date, son auteur, l'ancienne et la nouvelle valeur.
- Les textes affichés aux utilisateurs suivent les réglages.
