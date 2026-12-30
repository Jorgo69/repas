# Plan général

Validé par Jorgo le 2026-12-29.

## Règles d'avancement
1. **Un doute** : l'option recommandée est prise, notée dans `docs/choix-en-cours.md` (problème, choix, raison), et le travail continue.
2. **Un besoin extérieur manque** (compte, serveur) : une version simulée le remplace, et c'est noté.
3. **Un lot est fini** quand ses tests passent, que son essai a été joué, et que les lots d'avant marchent toujours. Un test en échec se corrige, il ne se saute pas.
4. **Une décision validée ne change pas** sans être signalée.
5. **Branches :** `dev`, `staging` et `main` sont permanentes. Tout passe par une branche dédiée (`feat/…`, `fix/…`, `chore/…`, `docs/…`) puis une PR fusionnée dans `dev`. Jamais de push direct.

## Les dossiers

```
repas/
  apps/api          Laravel, un dossier par module
  apps/web          Nuxt : public, client, vendeuse, livreur
  apps/admin        Vue seul : back-office
  packages/ui       composants et jetons, en Vue seul
  packages/contracts  appels générés par Orval
  services/moderation  analyse des photos
  docker, e2e, docs, maquettes
```

Les composants ont le préfixe `Ui` (`UiButton`), pas le nom de l'application, qui peut changer.

## Les lots
Chaque lot livre l'API, les écrans, sa partie du back-office, ses tests et ses README.

| Lot | On construit | Essai qui prouve que c'est bon | Décisions |
|---|---|---|---|
| 1. Fondations | Dossiers, Docker (PHP 8.5, PostgreSQL, Redis, faux email), qualité du code, tests | Une commande démarre tout, une autre lance tous les contrôles | 12, 20 |
| 2. Composants | `packages/ui` depuis la [planche](../maquettes/composants.html), page `/design-system`, clair et sombre | Chaque composant montré dans tous ses états, au clavier et à 360 px | 20 |
| 3. Socle de l'API | Trois identifiants, erreurs, connexion, rôles, réglages, traces, limites, mouvements d'argent | La commission change et l'ancienne valeur reste visible. Un appel envoyé deux fois agit une fois | 10, 12, 19 |
| 4. Photos et textes | Nettoyage, trois tailles, lecture des numéros, file de l'équipe, mots interdits, signalements | Une photo avec un numéro est refusée, sa position GPS a disparu | 21 |
| 5. Vendeuse et catalogue | Inscription, lieu, pièce, validation, catégories, modèles, plats, options, repères, prix de livraison | Une vendeuse prépare un Atassi composé et l'équipe valide son compte | 08, 09, 14, 15, 16 |
| 6. Semaine et vente publique | Semaine type, « Pas cette semaine », ventes, « Cette semaine », boutique, recherche, image à partager | La vente s'ouvre seule ; une semaine sautée ne s'ouvre pas | 01, 02, 07, 17, 18 |
| 7. Commande et paiement | Composition, réservation, FedaPay simulé puis en mode test, suivi, emails | 50 clients veulent le dernier plat : un seul l'obtient | 03, 06, 10, 17 |
| 8. Cuisine et livraison | Total à cuisiner, étiquettes, lien du livreur, itinéraire, code, sans réseau | Un livreur trouve un client avec GPS et un autre sans GPS, malgré une coupure | 04, 05, 15 |
| 9. Argent sortant | Mes gains, retraits, remboursements à la main, preuves, caisse | L'exemple de 5 600 F tombe juste jusqu'au dernier franc | 04, 10 |
| 10. Imprévus et confiance | Annulations, dates, modifications, réclamations, aide, avis, suspension | Chaque « ça tourne mal » des parcours est joué une fois | 02, 09, 17 |
| 11. Fidélité | Suivre, « Prévenez-moi », commande reçue en privé | Une nouvelle vente envoie un seul email par abonné | 07, 13, 17 |
| 12. Solidité | Parcours complets, 100 commandes ensemble, sécurité, accessibilité, vitesse, sauvegarde restaurée, guide de mise en ligne | Du compte de la vendeuse à son argent versé, sans aide, sur un petit écran | 11, 12 |

**Lot 13, avec Jorgo :** mise en ligne et essai réel de deux semaines avec 3 ou 4 vendeuses.

## Les tests
- **API :** Pest, 80 % du code au moins, plus de vrais appels avec `curl`. **Écrans :** Vitest. **Parcours :** Playwright, à 360 px et sur ordinateur.
- **Deux processus au plus, une suite à la fois**, pour ne pas faire chauffer le PC.
- Toujours obligatoires : dernier plat, double envoi, deux retraits ensemble, accès à la boutique d'une autre.

## Choix déjà pris pour ne pas s'arrêter

| Sujet | Choix |
|---|---|
| Composants | Reka UI habillé, en Vue seul, avec nos couleurs |
| Langue | français, textes rangés à part pour ajouter une langue plus tard |
| Thèmes | clair pour tous, sombre au choix ([décision 22](decisions/22-accueil-et-fond-clair.md)) |
| FedaPay | clé de test (sandbox) en local ; paiement simulé dans les tests automatiques, pour réussir, échouer, tarder ou arriver deux fois |
| Emails et SMS | faux envois en local ; vrai fournisseur branché à la mise en ligne |
| Photos sans Cloudflare | stockage local compatible, même code |
| PHP, libvips, Tesseract | dans Docker ; rien à installer sur le PC |
| Données d'essai | 5 vendeuses, 30 plats, une semaine complète, tout inventé |
