# Handlers

La logique : une classe par commande ou par lecture.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `SavePlanHandler.php` | Enregistre une semaine type et refait la vente qui attend. Une vente déjà ouverte ne bouge jamais. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SaveSaleHandler.php` | Enregistre une vente. Une fois ouverte, seuls ses plats, prix et quantités changent. | Ibra Le Jorgo | 29 Décembre 2026 |
| `SearchDishesHandler.php` | « Cette semaine » : les plats rangés par jour de remise, toutes vendeuses confondues (décision 17). | Ibra Le Jorgo | 29 Décembre 2026 |
| `ShowcaseOfHandler.php` | Vitrine de l'accueil : catégories qui ont un plat à commander, et vendeuses ouvertes, les mieux notées d'abord. | Ibra Le Jorgo | 30 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
