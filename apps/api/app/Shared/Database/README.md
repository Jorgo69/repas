# Database

Base des tables : identifiants, verrous d'ajout seul, règles vérifiées par la base.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `AppendOnly.php` | Interdit dans la base elle-même de modifier ou d'effacer une ligne : argent, traces, historique. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Check.php` | Règles vérifiées par la base : une valeur hors de la liste ou hors des limites est refusée, quel que soit le code. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Model.php` | Base de toutes les tables : identifiant UUID v7, dates en UTC qui ne changent pas par accident. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
