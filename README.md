# Wadu

Plateforme béninoise où l'on commande, à l'avance ou pour tout de suite, des plats faits maison auprès de vendeuses indépendantes. « Wadu » est un nom de travail, réglable.

**Phase actuelle : les 12 lots sont construits. Suite : la [mise en ligne](docs/mise-en-ligne.md).**

## Démarrer
Il faut Docker et Node 22.22 ou plus.

```bash
npm run demarrer
```

| Adresse | Quoi |
|---|---|
| http://localhost:3000 | site : public, client, vendeuse, livreur |
| http://localhost:3001 | back-office |
| http://localhost:57080 | API |
| http://localhost:57025 | emails reçus en local, jamais envoyés |

## Vérifier
```bash
npm run controles
```

Une fois après avoir copié le dépôt : `git config core.hooksPath .githooks`.

## Dossiers

| Dossier | Rôle |
|---|---|
| `apps/api` | API Laravel : tout le métier |
| `apps/web` | site Nuxt |
| `apps/admin` | back-office, en Vue seul |
| `packages/ui` | composants et couleurs communs |
| `packages/contracts` | appels à l'API, générés |
| `docker` | environnement local et images |
| `scripts` | commandes du projet |
| `e2e` | parcours joués dans un vrai navigateur |
| `docs` | décisions, parcours, schéma, design, plan |
| `maquettes` | écrans dessinés avant le code |

## Branches
`dev`, `staging` et `main` sont permanentes. Tout passe par une branche dédiée, puis une PR vers `dev`.
