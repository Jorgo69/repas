# Middleware

Contrôles faits avant chaque appel.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `IdentifyCall.php` | Exige X-Device-Id et X-Request-Id sur chaque appel, et les fait suivre dans les journaux et les tâches de fond (décision 19). | Ibra Le Jorgo | 29 Décembre 2026 |
| `OnlyOnce.php` | Une action envoyée deux fois n'agit qu'une fois : même Idempotency-Key, même réponse (décision 19). | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
