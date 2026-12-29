# Handlers

La logique : une classe par commande ou par lecture.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `AddPayoutAccountHandler.php` | Ajoute un numéro de retrait. Un changement attend 24 h et prévient la vendeuse : un voleur de téléphone ne vide pas ses gains. | Ibra Le Jorgo | 29 Décembre 2026 |
| `DecideShopReviewHandler.php` | Valide, demande une correction ou refuse un compte, une seule fois, et prévient la vendeuse. | Ibra Le Jorgo | 29 Décembre 2026 |
| `ListShopReviewsHandler.php` | Rassemble ce qu'il faut pour valider un compte : personne, titulaire, lieu, pièce déjà vue ailleurs. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SaveShopHandler.php` | Crée ou change la fiche d'une boutique, après contrôle de son nom. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SendIdentityHandler.php` | Garde la pièce, le nom et l'accord, puis envoie à l'équipe si tout est prêt. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
