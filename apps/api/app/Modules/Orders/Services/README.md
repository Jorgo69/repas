# Services

Calculs et règles réutilisés par plusieurs classes du module.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `Amounts.php` | Calcule tout ce qui est dû, avec les réglages du moment, gardés ensuite sur la commande (décision 10). | Ibra Le Jorgo | 29 Décembre 2026 |
| `Cart.php` | Relit le panier envoyé : plats, choix et prix viennent toujours de chez nous. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderClock.php` | Rend les portions des commandes restées sans paiement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderSteps.php` | Fait passer une commande d'une étape à l'autre, et l'écrit dans son historique. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderView.php` | Ce que le client voit de sa commande. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Portions.php` | Prend et rend des portions. La base tranche : jamais plus que le maximum, même à la même seconde. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TrackingLink.php` | Lien secret de suivi. Il se recalcule, donc rien de lisible n'est gardé dans la base. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
