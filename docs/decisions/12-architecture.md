# 12. L'architecture et les technologies

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** une base solide pour l'argent et les commandes, sans la lourdeur d'un gros projet au départ.

**Décision :** une API et deux applications séparées.

| Partie | Choix |
|---|---|
| API | Laravel, en modules CQRS |
| Site (public, client, vendeur) | Nuxt, pages publiques rendues par le serveur |
| Back-office | **Vue seul (Vite)**, adresse séparée, non indexé |
| Données | PostgreSQL ; Redis pour les tâches en attente |
| Photos | Cloudflare R2, images allégées |
| Hébergement | un serveur avec Dokploy |

**Principes :**
- **Registre de l'argent :** chaque mouvement est une ligne jamais effacée ; le solde d'un vendeur est la somme de ses lignes.
- **Règle copiée dans la commande** ([décision 10](10-modele-economique-reglable.md)).
- **Pas de survente :** deux clients ne peuvent pas obtenir la même dernière portion.
- **Étapes fixes d'une commande :** payée, en préparation, en route, livrée ; aucune ne se saute par erreur.
- **Départ léger :** ni temps réel ni PDF ; la page de suivi se rafraîchit seule, le reçu part par email.

**Raison :** Cette base a déjà fait ses preuves sur FedaPay, les gains et les retraits manuels avec cette base. Le back-office n'a besoin ni de Google ni d'aperçus de liens : Vue seul donne de simples fichiers, sans serveur Node à faire tourner.

**Options écartées :** NestJS (toute la partie argent serait à refaire) ; Nuxt pour le back-office.

**Impact :**
- Les composants partagés entre le site et le back-office sont écrits en Vue simple, sans rien de propre à Nuxt.
- Ne pas être indexé ne protège pas : le back-office exige une connexion forte et des droits par membre de l'équipe.
