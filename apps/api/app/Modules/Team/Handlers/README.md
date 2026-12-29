# Handlers

La logique : une classe par commande ou par lecture.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `ChangeSettingHandler.php` | Ajoute une valeur de réglage et garde la trace de l'ancienne. | Ibra Le Jorgo | 29 Décembre 2026 |
| `ListSettingsHandler.php` | Rassemble les réglages, du plus ancien changement au plus récent. | Ibra Le Jorgo | 29 Décembre 2026 |
| `OpenTeamSessionHandler.php` | Vérifie le mot de passe puis le code de l'application d'authentification. À la première connexion, donne le secret à enregistrer. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SaveStaffMemberHandler.php` | Enregistre un membre de l'équipe. Il reste toujours au moins un administrateur actif. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
