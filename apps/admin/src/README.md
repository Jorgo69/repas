# src

Code du back-office.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `App.vue` | Cadre du back-office : menu selon les rôles, page et notifications. | Ibra Le Jorgo | 29 Décembre 2026 |
| `dates.ts` | Dates affichées à l'heure du Bénin. | Ibra Le Jorgo | 29 Décembre 2026 |
| `main.css` | Styles du back-office : Tailwind et les jetons communs. | Ibra Le Jorgo | 29 Décembre 2026 |
| `main.ts` | Démarrage du back-office : adresse de l'API, données et navigation. | Ibra Le Jorgo | 29 Décembre 2026 |
| `options.test.ts` | Choix d'un plat modèle : texte et retour. | Ibra Le Jorgo | 29 Décembre 2026 |
| `options.ts` | Écrit et relit les choix d'un plat modèle en texte : une ligne par choix, « Poulet + 500 ». | Ibra Le Jorgo | 29 Décembre 2026 |
| `router.ts` | Adresses du back-office. Chaque page se télécharge à sa première ouverture et dit quels rôles elle demande. | Ibra Le Jorgo | 29 Décembre 2026 |
| `session.ts` | Le membre connecté et ses droits. L'API vérifie toujours ; ici on cache seulement ce qui ne sert à rien. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
