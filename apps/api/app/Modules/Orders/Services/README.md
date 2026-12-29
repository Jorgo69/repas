# Services

Calculs et règles réutilisés par plusieurs classes du module.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `Amounts.php` | Calcule tout ce qui est dû, avec les réglages du moment, gardés ensuite sur la commande (décision 10). | Ibra Le Jorgo | 29 Décembre 2026 |
| `Cart.php` | Relit le panier envoyé : plats, choix et prix viennent toujours de chez nous. | Ibra Le Jorgo | 29 Décembre 2026 |
| `CourierLinks.php` | Confie des commandes à un livreur, retrouve son lien, le coupe. | Ibra Le Jorgo | 29 Décembre 2026 |
| `DeliveryView.php` | Ce que la vendeuse et le livreur voient d'une commande : rien de personnel une fois remise. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Handover.php` | Prépare, part, remet le plat avec le code, ou note l'absence. | Ibra Le Jorgo | 29 Décembre 2026 |
| `HandoverClock.php` | Chaque minute : libère l'argent en attente, rappelle les plats oubliés, efface les vieilles positions. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderClock.php` | Rend les portions des commandes restées sans paiement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderSteps.php` | Fait passer une commande d'une étape à l'autre, et l'écrit dans son historique. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderView.php` | Ce que le client voit de sa commande. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Portions.php` | Prend et rend des portions. La base tranche : jamais plus que le maximum, même à la même seconde. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Release.php` | Rend l'argent d'une commande disponible pour la vendeuse, une seule fois. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SecretLinks.php` | Fabrique les liens secrets et arrête ceux qui en cherchent au hasard. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TrackingLink.php` | Lien secret de suivi. Il se recalcule, donc rien de lisible n'est gardé dans la base. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
