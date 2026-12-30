# Controllers

Reçoivent l’appel, passent la commande ou la lecture au bus, rendent la réponse.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `CourierController.php` | Le livreur, par son lien : ses livraisons, de la plus proche à la plus loin. | Ibra Le Jorgo | 29 Décembre 2026 |
| `CourierLinkController.php` | La vendeuse confie des commandes à un livreur, ou coupe son lien. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OrderController.php` | Passer une commande et retrouver les siennes. | Ibra Le Jorgo | 29 Décembre 2026 |
| `PrivateOrderController.php` | Commande reçue en privé : la vendeuse la saisit, le client reçoit le lien pour payer. | Ibra Le Jorgo | 30 Décembre 2026 |
| `ShopChangeController.php` | La vendeuse annule une commande ou propose une autre date. | Ibra Le Jorgo | 29 Décembre 2026 |
| `ShopOrderController.php` | La vendeuse : ses commandes, la cuisine et la remise. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TeamOrderController.php` | L'équipe retrouve une commande par sa référence, un nom ou un numéro. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TrackingChangeController.php` | Le client annule, modifie ou répond à une nouvelle date, depuis son lien. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TrackingController.php` | Page de suivi du client, par son lien secret. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
