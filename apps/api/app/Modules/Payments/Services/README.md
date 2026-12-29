# Services

Calculs et règles réutilisés par plusieurs classes du module.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `FedaPayGateway.php` | FedaPay. Aucune donnée du client ne part : il donne lui-même son numéro sur la page de paiement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `PaymentRecorder.php` | Enregistre un paiement confirmé : la commande et l'argent s'écrivent ensemble, ou pas du tout. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Payments.php` | Lance les paiements, puis relit leur état réel chez l'agrégateur. Rien d'autre ne prouve un paiement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `PaymentsTodo.php` | « À faire » : paiements à regarder. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SimulatedGateway.php` | Faux agrégateur, pour développer et tester : réussir, échouer, tarder ou se tromper de somme, sans argent. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
