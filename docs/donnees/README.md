# Schéma des données

Validé par Jorgo le 2026-12-29. C'est de la documentation : aucun code n'en dépend encore.

| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `schema-1-ventes.dbml` | Personnes, lieux, catalogue, semaines types, ventes | Ibra Le Jorgo | 2026-12-29 |
| `schema-2-commandes.dbml` | Commandes, liens des livreurs | Ibra Le Jorgo | 2026-12-29 |
| `schema-3-argent-confiance.dbml` | Argent, confiance, réglages, traces | Ibra Le Jorgo | 2026-12-29 |

Les trois fichiers forment un seul schéma (54 tables). Pour le voir en image : coller les trois, à la suite, dans dbdiagram.io.

## Vue simple

```mermaid
erDiagram
    BOUTIQUE ||--o{ PLAT : propose
    BOUTIQUE ||--o{ SEMAINE_TYPE : regle
    SEMAINE_TYPE ||--o{ VENTE : "cree chaque semaine"
    BOUTIQUE ||--o{ VENTE : ouvre
    LIEN_LIVREUR ||--o{ COMMANDE : "confie a"
    VENTE ||--|{ PLAT_EN_VENTE : contient
    PLAT ||--o{ PLAT_EN_VENTE : "mis en vente"
    PLAT ||--o{ OPTION : "se compose avec"
    VENTE ||--|{ CRENEAU : "livre pendant"
    VENTE ||--o{ COMMANDE : recoit
    COMMANDE ||--|{ LIGNE : contient
    PLAT_EN_VENTE ||--o{ LIGNE : "choisi dans"
    COMMANDE ||--o{ PAIEMENT : "payee par"
    COMMANDE ||--o{ REMBOURSEMENT : "peut ouvrir"
    COMMANDE ||--o{ RECLAMATION : "peut ouvrir"
    BOUTIQUE ||--o{ RETRAIT : demande
```

## Choix importants
1. **Une personne = un seul compte.** Elle commande avec, et si elle veut vendre, elle ouvre une boutique sur ce même compte. Pas de table « profil » : un client n'a aucune donnée propre, et la boutique est déjà le profil de vente.
2. **Une commande garde ses propres copies** : nom du plat, options, prix et règles. Changer un prix ou la commission ne touche jamais une commande payée.
3. **Un client sans compte** est écrit dans sa commande. S'il crée un compte, on y rattache ses commandes.
4. **Pas de survente** : la base refuse que le nombre pris dépasse le maximum.
5. **Un réglage ne s'écrase pas** : on ajoute une nouvelle valeur avec sa date de départ.
6. **L'argent s'écrit en mouvements**, jamais en solde modifié à la main.
7. **Les données sensibles** (pièce, numéro de retrait, code de remise) sont chiffrées ou dans un fichier privé.

## L'argent, sur un exemple
Plats 5 000 F, livraison 500 F, frais de paiement 100 F, commission 10 %. Le client paie 5 600 F. Les taux sont des exemples.

Positif : ce que nous avons. Négatif : ce que nous devons ou gagnons. **Chaque mouvement fait toujours 0.**

| Fait | Mouvement |
|---|---|
| Le client paie, l'agrégateur garde 100 F | agrégateur +5 500 ; vendeuse en attente −5 000 ; commission en attente −500 |
| Le plat est livré | en attente +5 000, disponible −5 000 ; commission en attente +500, commission −500 |
| Elle demande son argent | disponible +5 000 ; demandé −5 000 |
| On envoie 4 900 F de nos fonds, l'envoi coûte 100 F | demandé +5 000 ; nos fonds −5 000 |
| On récupère chez l'agrégateur | nos fonds +5 000 ; agrégateur −5 000 |
| **À la fin** | agrégateur +500 ; commission −500 : il reste exactement notre part |

La vendeuse gagne 4 500 F sur les plats et 500 F de livraison, soit 5 000 F.

**Si la commande est annulée après paiement**, selon la [décision 10](../decisions/10-modele-economique-reglable.md) :

| Qui annule | Le client reçoit | Qui supporte les 100 F de frais |
|---|---|---|
| Le client, à temps | 5 500 F | lui : annoncé avant de payer |
| La vendeuse, ou plat non livré | 5 600 F | la vendeuse, sur ses gains |

Le coût d'envoi du remboursement est un réglage à part : à 0 F pour le client au départ, donc pris par la plateforme. Jorgo décidera plus tard s'il est facturé.

## Volontairement absent de la première version
Livreurs de la plateforme avec un compte, position du livreur en direct, application mobile, messagerie, promotions, portefeuille rechargeable.

## Historique
- 2026-12-29 : première version, tirée des décisions 01 à 16 et des trois parcours.
- 2026-12-29 : frais d'annulation alignés sur la décision 10 ; ajout de la liste d'attente, de la limite par client, des demandes d'aide et des modifications de commande (décision 17).
- 2026-12-29 : corrections demandées par Jorgo : GPS facultatif et repères connus, prix de distance fixés par la plateforme (devenus des modèles ensuite), semaine type, livraisons confiées à un livreur (décisions 15, 16, 18). Commandes sorties dans leur propre fichier.
- 2026-12-29 : une référence par tentative de paiement et cas du double paiement, d'après la documentation FedaPay ([system design](../system-design.md)).
- 2026-12-29 : clés d'envoi unique et demande d'appel, venues de l'[API design](../api-design.md).
- 2026-12-29 : prix modèles que la boutique garde ou remplace (décision 16) ; appareils et numéros d'appel (décision 19).
- 2026-12-29 : contrôle des photos et des textes (décision 21).
- 2026-12-30 : repères très connus, repères vérifiés et lieux qui manquent ([décision 24](../decisions/24-reperes-connus.md)).
