# Controllers

Reçoivent l’appel, passent la commande ou la lecture au bus, rendent la réponse.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `PaymentController.php` | Payer une commande depuis sa page de suivi. | Ibra Le Jorgo | 29 Décembre 2026 |
| `PaymentIssueController.php` | Paiements étranges : la finance les regarde et dit ce qu'il en est. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SimulatedPaymentController.php` | Joue la réponse d'un client sur la fausse page de paiement. N'existe pas en vrai. | Ibra Le Jorgo | 29 Décembre 2026 |
| `WebhookController.php` | Confirmations envoyées par FedaPay. Elles préviennent, elles ne prouvent rien : on relit toujours. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
