# Parcours du client

Validé par Jorgo le 2026-12-29.

**Objectif :** commander et payer en moins de 2 minutes depuis un lien WhatsApp, sans compte ni application.

## Cas d'utilisation

```mermaid
flowchart LR
    C((Client))
    V((Vendeuse))
    E((Équipe))
    subgraph Wadu
        U1([Chercher un plat])
        U2([Composer son plat])
        U3([Commander et payer])
        U4([Suivre sa commande])
        U5([Annuler à temps])
        U6([Recevoir avec son code])
        U7([Signaler un problème])
        U8([Donner un avis])
        U9([Suivre une vendeuse])
        U10([Retrouver ses commandes])
    end
    C --- U1
    C --- U2
    C --- U3
    C --- U4
    C --- U5
    C --- U6
    C --- U7
    C --- U8
    C --- U9
    C --- U10
    U6 --- V
    U7 --- V
    U7 --- E
```

## Le chemin complet

```mermaid
flowchart TD
    A[Lien dans un statut] --> C[Page de la vente]
    B[Recherche sur le site] --> C
    C --> D[Choix et composition du plat]
    D --> F[Jour, puis livraison ou retrait]
    F --> G{Livraison possible ?}
    G -- non --> H[Retrait proposé, ou autre vendeuse]
    G -- oui --> I[Nom, numéro, email facultatif]
    H --> I
    I --> J[Récapitulatif]
    J --> K{Paiement confirmé ?}
    K -- non --> J
    K -- oui --> L[Page de suivi avec le code]
    L --> M[Plat reçu, code donné]
    M --> N[Avis et suivre la vendeuse]
    M --> O[Problème signalé]
```

## Le paiement

```mermaid
sequenceDiagram
    actor C as Client
    participant W as Wadu
    participant A as Agrégateur
    actor V as Vendeuse
    C->>W: Confirme sa commande
    W->>W: Réserve les plats 10 minutes
    W->>A: Demande le paiement
    A->>C: Demande de valider sur le téléphone
    C->>A: Valide
    A->>W: Paiement confirmé
    W->>W: Vérifie le montant et enregistre
    W->>C: Page de suivi, code et reçu
    W->>V: Nouvelle commande payée
```

## Étapes

### 1. Découvrir
- **Depuis un lien :** il arrive directement sur la vente.
- **Depuis le site :** il touche un jour de livraison et voit les plats de ce jour, toutes vendeuses confondues ([décision 22](../decisions/22-accueil-et-fond-clair.md)). Il peut aussi chercher un plat, filtrer par ville ou « près de moi ». Les plats commandables passent en premier. L'accueil montre aussi les catégories en images, ce qui ferme dans la journée et les vendeuses bien notées. Toucher un plat ouvre la vente sur ses choix.
- **Ça tourne mal :** vente fermée, il voit la prochaine si elle existe et « Suivre cette vendeuse » ; aucun résultat, on lui montre les ventes les plus proches.

### 2. Comprendre la vente
- **Il voit d'abord :** le plat en photo, le prix, « Commandez avant vendredi 18 h », « Livré samedi, 12 h à 15 h », et ce qu'il reste. Sur téléphone, une ligne par plat ; sur ordinateur, une grille et le panier fixe à droite.

### 3. Composer
- **Il fait :** ajoute, retire, choisit sa portion. Le prix change sous ses yeux. Un choix obligatoire porte l'étiquette « Obligatoire », puis « Choisi » ; tant qu'il manque, le bouton le nomme.
- **Ça tourne mal :** choix obligatoire oublié, on l'amène dessus ; option épuisée, elle est grisée avec le mot « épuisé » ; plat épuisé, « Prévenez-moi » ; maximum par client atteint, on le lui dit.

### Le panier
- **Il voit partout :** le nombre de plats choisis. Le panier range les plats par vendeuse, et chacune se paie à part ([décision 23](../decisions/23-une-vraie-boutique.md)).
- **Il fait :** change une quantité, enlève un plat, peut l'annuler.
- **Ça tourne mal :** vente finie, ses plats sortent du panier et on le lui dit.

### 4. Où et quand
- **Il voit :** seulement les jours prévus par la vendeuse.
- **Il écrit toujours une indication :** « portail bleu, en face de la pharmacie ».
- **S'il peut, il ajoute son GPS :** « Je suis ici ». Sinon, il choisit le repère connu le plus proche. Il pourra ajouter sa position après avoir payé.
- **Il peut commander pour un autre :** lieu et numéro de la personne qui reçoit.
- **Il voit :** le prix de livraison de cette vendeuse, selon la distance.
- **Ça tourne mal :** trop loin, il le sait avant de payer et on lui propose le retrait s'il existe.

### 5. Payer
- **Il donne :** nom, numéro, email facultatif (« pour recevoir votre reçu et votre suivi »).
- **Il voit :** plats, livraison, frais de paiement, règle d'annulation, et le total complet, qui ne bougera plus. Tant que le lieu manque, le total dit « sans livraison ».
- **Il sait ce qui reste :** chaque partie remplie porte « Fait » ; le bouton nomme ce qui manque et y amène. Sur ordinateur, le récapitulatif reste fixe à droite.
- **Ça tourne mal :**
  - paiement refusé, son panier est gardé et il réessaie ;
  - réseau coupé après le paiement, la page retrouve l'état réel : il ne paie jamais deux fois ;
  - paiement confirmé après les 10 minutes, la commande passe s'il reste des plats, sinon l'équipe est prévenue et s'occupe de le rembourser.

### 6. Suivre
- **Il voit :** où en est sa commande, en une phrase et étape par étape, le lieu, l'heure prévue, son code de remise.
- **Il fait :** annule avant l'heure limite (remboursé sauf les frais de paiement, comme annoncé avant de payer), ou demande à être appelé par la vendeuse. Il ne voit jamais son numéro.
- **Il modifie :** lieu, créneau ou options, au même prix, jusqu'à l'heure limite. Si le prix change, il annule et recommande.
- **Besoin d'aide :** un bouton présent partout, avec le délai de réponse affiché.
- **La vendeuse propose une autre date :** il accepte, ou il refuse et il est remboursé. Sans réponse avant la livraison prévue, il est remboursé.
- **Lien perdu :** son numéro ou son email, un code reçu, et il retrouve ses commandes.

### 7. Recevoir
- **Il fait :** regarde son plat, puis donne son code.
- **Ça tourne mal :** rien n'est arrivé, bouton « Je n'ai pas reçu mon plat » dès la fin du créneau.

### 8. Après
- **Il fait :** note la vendeuse, la suit, recommande en un clic. L'avis n'est jamais obligatoire.
- **Signaler** un plat, une boutique ou un avis, sans compte.
- **Problème :** photo, explication, puis son choix : une partie de l'argent, tout l'argent, ou un autre plat.

## États

### Réclamation
```mermaid
stateDiagram-v2
    state "Signalée" as signalee
    state "Réponse de la vendeuse" as reponse
    state "Décision de l'équipe" as decision
    state "Acceptée" as acceptee
    state "Refusée, avec la raison" as refusee
    [*] --> signalee
    signalee --> reponse: vendeuse répond
    signalee --> decision: pas de réponse à temps
    reponse --> acceptee: accord
    reponse --> decision: désaccord
    decision --> acceptee
    decision --> refusee
    acceptee --> [*]
    refusee --> [*]
```

### Remboursement
```mermaid
stateDiagram-v2
    state "À faire" as afaire
    state "Pris par l'équipe" as pris
    state "Envoyé, avec preuve" as envoye
    state "À reprendre" as reprendre
    [*] --> afaire
    afaire --> pris: un membre le prend
    pris --> envoye: envoi réussi
    pris --> reprendre: envoi impossible
    reprendre --> pris: numéro corrigé
    envoye --> [*]
```

## Comment on saura que c'est réussi
- commande payée en moins de 2 minutes depuis le lien ;
- la plupart des clients donnent leur email ;
- aucun client ne demande à la vendeuse « tu as reçu ma commande ? ».
