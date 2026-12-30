# System design

Validé par Jorgo le 2026-12-29. Complète la [décision 12](decisions/12-architecture.md) : comment les pièces travaillent ensemble, et ce qui se passe quand l'une tombe.

## 1. Vue d'ensemble

```mermaid
flowchart LR
    P[Client, vendeuse, livreur] --> N[Site Nuxt]
    T[Équipe] --> B[Back-office Vue]
    N --> A[API Laravel]
    B --> A
    A --> D[(PostgreSQL)]
    A --> R[(Redis)]
    R --> W[Travailleur]
    H[Horloge, chaque minute] --> W
    W --> D
    W --> E[Email et SMS]
    A --> F[FedaPay]
    W --> F
    F -. confirmation .-> A
    A --> S[Photos et pièces, R2]
```

- **PostgreSQL est la seule vérité.** Si Redis perd tout, le travail en attente se retrouve depuis la base.
- **Travailleur :** ce qui peut attendre (emails, SMS, vérifications) ne ralentit jamais un écran.
- **Un seul serveur** au départ, avec une base sauvegardée ailleurs.

## 2. Les modules de l'API
Chacun possède ses tables ; les autres passent par lui.

| Module | Responsable de |
|---|---|
| Identité | comptes, codes de connexion, accords |
| Boutiques | boutique, pièce, validation, numéro de retrait |
| Catalogue | catégories, modèles, plats, options |
| Lieux | villes, repères connus, prix de distance |
| Ventes | semaine type, ventes, stock, liste d'attente, abonnés |
| Commandes | commande, étapes, modifications, liens des livreurs |
| Paiements | FedaPay uniquement ; remplaçable par un autre agrégateur |
| Argent | mouvements, retraits, remboursements, caisse |
| Confiance | réclamations, avis, demandes d'aide |
| Contrôle | photos, textes, signalements, mots interdits |
| Messages | email, SMS, puis WhatsApp |
| Équipe et réglages | membres, rôles, réglages, traces |

## 3. Le dernier plat
Deux clients veulent la dernière portion au même instant. La base fait une seule opération : « prends 1 **si** pris + 1 ≤ maximum ». Le premier l'obtient, le second voit « épuisé ». Aucun calcul n'est fait avant sur l'écran. La même opération vérifie la limite par client. Les autres cas d'actions simultanées sont dans l'[API design](api-design.md), partie 10.

La réservation dure 10 minutes (réglable), puis l'horloge rend la portion et prévient la liste d'attente.

## 4. Le paiement

```mermaid
flowchart TD
    A[Confirmation FedaPay, retour du client ou horloge] --> B[Relire le paiement chez FedaPay]
    B --> C{Approuvé, bon montant ?}
    C -- pas encore --> D[Réessayer plus tard]
    C -- montant différent --> E[Bloquer et alerter la finance]
    C -- oui --> F{Déjà enregistré ?}
    F -- oui --> G[Ne rien faire]
    F -- non --> H{Commande déjà payée ?}
    H -- oui --> I[Double paiement : à voir par l'équipe]
    H -- non --> J{Portion et vente encore possibles ?}
    J -- oui --> K[Commande payée et argent écrit ensemble]
    J -- non --> L[Trop tard : à voir par l'équipe]
```

D'après la [documentation FedaPay](https://docs.fedapay.com/fr/integration-api/collects-management.md) :

| Fait | Notre réponse |
|---|---|
| Un paiement en attente expire après 24 h, pas 10 minutes | Un paiement tardif est accepté s'il reste une portion et que la vente est ouverte, sinon il va dans la liste de l'équipe |
| « Refusé » et « annulé » ne sont pas définitifs | Jamais traités comme une fin : l'horloge revérifie jusqu'à l'expiration |
| L'adresse de retour ne prouve rien | On relit toujours l'état chez FedaPay |
| La confirmation est signée et renvoyée jusqu'à 9 fois | Signature vérifiée, réponse immédiate, traitement ensuite ; un doublon ne compte pas |
| [Après 10 échecs, FedaPay coupe l'envoi](https://docs.fedapay.com/fr/integration-api/webhooks.md) | Option de coupure décochée, et l'horloge vérifie seule : aucun paiement perdu |
| Une référence à nous est possible, unique | Une par tentative : `WD-2027-000123-1` |

**Remboursements :** jamais par FedaPay, jamais automatiques. Le client signale chez nous et l'équipe s'en occupe à la main ([décision 04](decisions/04-gains-et-retraits.md)).

**À demander à FedaPay :** tarifs et paiements de test.

## 5. L'argent
- Le changement d'étape d'une commande et son mouvement d'argent s'écrivent **ensemble ou pas du tout**.
- Un mouvement ne se modifie jamais ; une erreur se corrige par un nouveau mouvement.
- Un retrait bloque d'abord les gains de la vendeuse : deux demandes en même temps ne sortent pas deux fois la même somme.

## 6. La semaine type
Chaque minute, l'horloge ouvre, ferme, rappelle et libère ce qui est arrivé à son heure.
- Une seule vente par semaine type et par semaine : la base refuse un doublon.
- Serveur arrêté à l'heure d'ouverture : au retour, la vente s'ouvre avec du retard.
- L'heure limite est vérifiée **à chaque commande**, même si l'horloge est en retard.
- Toutes les heures sont celles du Bénin.

## 7. Quand quelque chose tombe

| Panne | Ce que voit la personne | Ce qui se passe |
|---|---|---|
| FedaPay | « Le paiement est indisponible, votre panier est gardé » | catalogue et suivi continuent |
| Email ou SMS | rien : la page de suivi suffit | nouvel essai, puis alerte à l'équipe |
| Réseau de la vendeuse ou du livreur | dernière liste reçue, avec son heure | les actions partent au retour du réseau, une seule fois |
| Photos | nom et prix du plat, sans photo | la commande reste possible |
| Contrôle des photos | « Photo en vérification » | jamais publiée sans contrôle, le plat reste en vente |
| Travailleur | rien | les tâches attendent, alerte |
| Serveur entier | page d'attente | remise en route depuis la sauvegarde |

**Une seule fois :** chaque action porte une `Idempotency-Key` ; si elle arrive deux fois, la seconde reçoit la même réponse. Avec `X-Device-Id` et `X-Request-Id`, on suit un incident du téléphone jusqu'au mouvement d'argent ([décision 19](decisions/19-identifiants-des-appels.md)).

## 8. Rapidité
- Page d'une vente : utile en moins de 2,5 s en 4G moyenne, moins de 300 Ko avec sa première photo.
- Les pages publiques sont gardées quelques secondes ; le stock est toujours revérifié à la commande.
- Photos en trois tailles, nettoyées et allégées ([décision 21](decisions/21-controle-des-contenus.md)).

**Charge prévue :** environ 20 vendeuses et 800 commandes par semaine, avec une pointe avant l'heure limite du vendredi. Un serveur suffit largement. Avant l'essai, on le vérifie avec 100 commandes simultanées.

**Pour grandir, dans l'ordre :** serveur plus grand, base séparée, puis plusieurs API. Rien à réécrire : l'API ne garde aucun état.

## 9. Sécurité
- **Codes et liens :** liens secrets longs et enregistrés sous forme illisible ; code de remise bloqué après 5 essais ; demandes de code limitées par numéro et par appareil.
- **Pièces d'identité :** espace privé séparé, lien valable quelques minutes, chaque lecture enregistrée.
- **Droits vérifiés par l'API**, jamais seulement par l'écran : une vendeuse ne peut lire que sa boutique.
- **Total recalculé par l'API** à partir des prix de la vendeuse, jamais repris du téléphone.
- **Back-office :** mot de passe, code, droits par rôle, session courte.
- **Journaux** sans numéro, code ni pièce.
- **Durées de garde :** contrats 10 ans (cadre légal (document interne)) ; positions GPS effacées 30 jours après la livraison (réglable, à confirmer avec l'APDP).

## 10. Sauvegardes et surveillance
- Base sauvegardée en continu, hors du serveur et chiffrée. Objectif : perdre au plus 15 minutes, repartir en moins de 2 heures.
- **Une restauration est essayée chaque mois** : une sauvegarde jamais essayée ne compte pas.
- Module `Watch` : sauvegardes, ménage de nuit, état technique. Marche à suivre : [mise en ligne](mise-en-ligne.md).
- Alertes à l'équipe : paiement non vérifié, écart de caisse, vente non ouverte, tâches en retard, sauvegarde ratée, disque presque plein.

## 11. Trois environnements
Local (fausses données), test (FedaPay en mode test), réel. Les clés ne se croisent jamais et ne sont pas dans le code.
