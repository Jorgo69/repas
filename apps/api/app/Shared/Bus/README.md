# Bus

Le bus : reçoit une commande ou une lecture et la confie à sa classe.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `BusServiceProvider.php` | Rend les deux bus uniques dans l'application. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Command.php` | Marque une demande de changement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `CommandBus.php` | Confie chaque commande à la classe qui la traite. | Ibra Le Jorgo | 29 Décembre 2026 |
| `CommandHandler.php` | Contrat d'une classe qui traite une commande. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Query.php` | Marque une demande de lecture. | Ibra Le Jorgo | 29 Décembre 2026 |
| `QueryBus.php` | Confie chaque lecture à la classe qui la traite. | Ibra Le Jorgo | 29 Décembre 2026 |
| `QueryHandler.php` | Contrat d'une classe qui traite une lecture. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
