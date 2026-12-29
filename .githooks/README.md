# .githooks

Contrôles lancés par git avant un commit ou un push. À activer une fois : `git config core.hooksPath .githooks`.

| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `commit-msg` | format du message, aucun outil ni co-auteur | Ibra Le Jorgo | 2026-12-29 |
| `pre-commit` | identité de l'auteur, aucune clé secrète | Ibra Le Jorgo | 2026-12-29 |
| `pre-push` | aucun push direct vers `dev`, `staging`, `main` | Ibra Le Jorgo | 2026-12-29 |

## Historique
- 2026-12-29 : création. Le dépôt est public, d'où la recherche de clés avant chaque commit.
