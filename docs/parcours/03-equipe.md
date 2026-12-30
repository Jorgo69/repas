# Parcours de l'équipe (back-office)

Validé par Jorgo le 2026-12-29.

**Objectif :** ouvrir le back-office et savoir en 10 secondes quoi faire en premier.

## Les rôles

| Rôle | Fait |
|---|---|
| Administrateur | tout, dont les réglages, les membres et leurs droits |
| Vérification | valide les comptes vendeurs, voit les pièces |
| Finance | envoie les retraits et les remboursements |
| Support | suit les commandes, traite les réclamations |
| Catalogue | gère les catégories et les plats modèles |

Une même personne peut avoir plusieurs rôles : au début, tu peux tout faire seul. Chaque connexion demande un mot de passe et un code.

## Cas d'utilisation

```mermaid
flowchart LR
    A((Administrateur))
    R((Vérification))
    F((Finance))
    S((Support))
    K((Catalogue))
    subgraph Back-office
        U1([Changer les réglages])
        U2([Gérer l'équipe et les droits])
        U3([Suspendre un vendeur])
        U4([Valider un compte])
        U5([Envoyer un retrait])
        U6([Envoyer un remboursement])
        U7([Contrôler la caisse])
        U8([Suivre une commande])
        U9([Trancher une réclamation])
        U10([Gérer catégories et modèles])
        U11([Masquer un plat ou un avis])
    end
    A --- U1
    A --- U2
    A --- U3
    R --- U4
    F --- U5
    F --- U6
    F --- U7
    S --- U8
    S --- U9
    S --- U11
    K --- U10
```

## L'accueil : « À faire »
Une seule liste, la plus urgente en haut. Chaque ligne dit depuis combien de temps elle attend. Une demande d'aide en retard passe en haut.

| Priorité | Exemple |
|---|---|
| 1 | Signalement d'intoxication |
| 2 | Remboursements à envoyer |
| 3 | Réclamations à trancher |
| 4 | Retraits à envoyer |
| 5 | Comptes à valider, ceux qui ont une vente prête d'abord |
| 6 | Demandes d'aide |
| 7 | Photos et textes à vérifier |
| 8 | Catégories proposées |

## Étapes

### 1. Valider un compte
- **Il voit :** la pièce, le nom, le titulaire du numéro Mobile Money, le lieu et les plats déjà préparés.
- **Il fait :** valide, demande une correction ou refuse, avec une raison choisie dans une liste.
- **Ça tourne mal :** le nom du compte Mobile Money est différent, il appelle avant de valider ; la même pièce sert à un autre compte, une alerte s'affiche.

### 2. Envoyer un retrait

```mermaid
sequenceDiagram
    actor V as Vendeuse
    participant W as Wadu
    actor F as Finance
    V->>W: Demande son argent
    W->>W: Bloque la somme et fige les frais
    W->>F: Retrait à envoyer
    F->>W: Prend la demande
    F->>V: Envoie l'argent hors de Wadu
    F->>W: Enregistre la référence et la preuve
    W->>V: Argent envoyé, avec la preuve
```

- **Il voit :** le montant exact, le numéro, le titulaire, et d'où part l'argent : nos fonds ou un retrait chez l'agrégateur.
- **Ça tourne mal :** deux membres ouvrent la même demande, le premier qui la prend la bloque ; envoi impossible, il note la raison et la somme redevient disponible.

### 3. Rembourser un client
- **Même principe :** il prend, envoie, dépose la preuve. Le client est prévenu à la décision, puis à l'envoi.
- **Le numéro proposé** est celui qui a payé.

### 4. Trancher une réclamation
- **Il voit :** la commande, la photo, les deux versions et l'historique des deux personnes.
- **Il fait :** rembourse une partie ou tout, demande un nouveau plat, ou refuse. Il écrit toujours la raison.
- **Intoxication :** les ventes de la vendeuse sont suspendues tout de suite, le temps de vérifier.

### 5. Suspendre un vendeur
- **Avant de confirmer, il voit :** les ventes ouvertes, les clients touchés et le montant à rembourser.
- **L'argent déjà gagné** reste dû au vendeur, moins ce qu'il doit.

### 6. Changer un réglage
- **Il voit :** la valeur actuelle, la date et l'auteur du dernier changement.
- **Il fait :** change la valeur et choisit quand elle s'applique. L'écran rappelle : « Les commandes déjà payées ne changent pas. »

- **Prix de livraison :** l'équipe règle les prix modèles, par ville. L'écran dit combien de boutiques les suivent et seront touchées.
- **Repères connus :** l'équipe ajoute marchés, carrefours et pharmacies, avec leur position. Elle vérifie chaque position, choisit les plus connus, et répond aux lieux cherchés sans résultat ou proposés par les vendeuses ([décision 24](../decisions/24-reperes-connus.md)).

- **Mots interdits :** l'équipe tient les listes et teste un texte avant d'ajouter une règle.

### 7. Contrôler la caisse
Chaque jour, on compare ce que dit Wadu avec le solde réel chez l'agrégateur :

> argent reçu des clients − argent envoyé et frais = dû aux vendeurs + à rembourser + part de Wadu

- **Nos fonds avancés** sont suivis à part, jusqu'à leur récupération.
- **Ça tourne mal :** un écart apparaît, il est signalé avec les opérations en cause ; rien n'est corrigé en silence.

## États d'un retrait

```mermaid
stateDiagram-v2
    state "Demandé" as demande
    state "Pris par la finance" as pris
    state "Versé, avec preuve" as verse
    state "Annulé par la vendeuse" as annule
    state "Échoué, somme rendue" as echoue
    [*] --> demande
    demande --> pris: un membre le prend
    demande --> annule: tant qu'il n'est pas pris
    pris --> verse: envoi réussi
    pris --> echoue: envoi impossible
    verse --> [*]
    annule --> [*]
    echoue --> [*]
```

## Règles de sécurité
- Chaque action sensible garde son auteur, sa date et sa raison.
- Personne ne modifie un montant à la main : on ajoute une correction visible.
- Voir une pièce d'identité ou un numéro complet est enregistré.
- Quand l'équipe grandira, celui qui décide un remboursement ne sera pas celui qui l'envoie. C'est un réglage, coupé au départ.

## Comment on saura que c'est réussi
- aucun compte en attente plus d'un jour ;
- aucun retrait envoyé deux fois ;
- caisse sans écart en fin de journée.
