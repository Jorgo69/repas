# Parcours de la vendeuse

Validé par Jorgo le 2026-12-29, avec la localisation de la [décision 15](../decisions/15-localisation-et-vie-privee.md).

**Objectif :** préparer sa première vente en moins de 5 minutes de saisie, sur son téléphone, sans aide.

## Cas d'utilisation

```mermaid
flowchart LR
    V((Vendeuse))
    E((Équipe))
    C((Client))
    L((Livreur))
    subgraph Wadu
        U1([Créer son compte])
        U2([Valider un compte])
        U3([Gérer ses plats])
        U4([Ouvrir une vente])
        U5([Partager une vente])
        U6([Commander et payer])
        U7([Suivre ses commandes])
        U8([Voir le total à cuisiner])
        U9([Livrer avec le code])
        U10([Demander un retrait])
        U11([Envoyer l'argent])
        U12([Annuler ou proposer une autre date])
    end
    V --- U1
    V --- U3
    V --- U4
    V --- U5
    V --- U7
    V --- U8
    V --- U9
    V --- U10
    V --- U12
    E --- U2
    E --- U11
    C --- U6
    L --- U9
```

## Le chemin complet

```mermaid
flowchart TD
    A[Inscription] --> B[Pièce d'identité et numéro de retrait]
    B --> C{Validation par l'équipe}
    B --> D[Premier plat]
    D --> F[Première vente préparée]
    C -- à corriger --> B
    C -- refusé --> X[Fin, avec la raison]
    C -- validé --> G{Vente prête ?}
    F --> G
    G -- oui --> H[Vente ouverte et partagée]
    H --> I[Commandes payées]
    I --> J[Total à cuisiner]
    J --> K[Livraison avec le code]
    K --> M[Argent disponible]
    M --> N[Demande de retrait]
    N --> O[Argent envoyé par l'équipe]
    O --> P{Cette semaine ?}
    P -- rien à faire --> H
    P -- pas cette semaine --> Q[Semaine sautée]
    Q --> P
```

**Point clé :** elle n'attend pas pour travailler. Pendant que l'équipe vérifie sa pièce, elle prépare ses plats et sa vente. Dès la validation, elle ouvre sa vente en un clic. Avant, rien n'est visible au public.

## Étapes

### 1. Inscription
- **Elle voit :** « Vendez vos plats. Vos clients commandent, vous cuisinez. »
- **Elle fait :** numéro, code reçu, nom de sa boutique, puis son lieu : une indication avec ses mots et, si possible, « Je suis ici » (GPS). Sans GPS, elle choisit un repère connu.
- **Elle est rassurée :** « Vos clients ne voient jamais votre nom, votre numéro ni votre position exacte. »
- **Ça tourne mal :** code non reçu, elle le redemande après 30 secondes ; numéro déjà utilisé, elle est invitée à se connecter.

### 2. Vérification
- **Elle voit :** pourquoi on demande la pièce et qui la verra.
- **Elle fait :** photo de sa pièce, numéro Mobile Money de ses retraits et nom de son titulaire, accord sur les conditions en français facile.
- **Ensuite :** « Nous vérifions votre compte. Préparez votre premier plat en attendant. »
- **Ça tourne mal :** photo floue, on le dit tout de suite ; pièce refusée, elle reçoit la raison et recommence cette seule étape.

### 3. Premier plat
- **Elle voit :** les plats modèles avec photo : Atassi, Amiwo, etc., puis « Mon plat n'est pas là ».
- **Elle fait :** choisit, prend sa photo, met son prix. Les options du modèle sont déjà proposées ; elle coche et ajuste.
- **Sa photo :** allégée et contrôlée toute seule. Un numéro visible : « Reprenez la photo sans numéro : vos clients commandent ici. » Un doute : « Photo en vérification » ; le plat reste en vente avec la photo du modèle.
- **Ça tourne mal :** prix étrange (100 F ou 100 000 F), on demande « C'est bien 100 000 F ? » ; pas de photo, elle peut continuer, mais une photo est demandée avant d'ouvrir la vente.

### 4. Sa semaine type, en trois questions
Elle la règle **une seule fois** ; elle se répète ensuite toute seule ([décision 18](../decisions/18-semaine-type.md)). « Juste une fois » reste possible.
1. **Quels plats, et combien de chaque ?** Facultatif : un maximum par client.
2. **Quand prenez-vous les commandes ?** Déjà proposé : du lundi au vendredi 18 h.
3. **Quand et comment le client reçoit-il son plat ?** Déjà proposé : samedi et dimanche. Retrait sur place, livraison ou les deux, et jusqu'à quelle distance. Nos prix de livraison sont déjà appliqués ; elle les garde ou met les siens.

- **Avant d'ouvrir :** elle voit la page exactement comme son client la verra.
- **Ça tourne mal :** heure limite après la livraison, impossible à choisir ; compte pas encore validé, la vente est gardée prête, et si l'heure limite passe, on lui propose de nouvelles dates.

### 5. Partage
- **Elle voit :** « Votre vente est ouverte ! », l'image prête et un grand bouton « Partager sur WhatsApp ».
- **En même temps :** ses abonnés reçoivent leur email.
- **Ça tourne mal :** personne n'a commandé à mi-parcours, on lui propose de repartager.

### 6. Commandes
- **Elle voit :** le nombre de commandes, le montant gagné, puis la liste. Chaque commande est déjà payée.
- **Elle fait :** rien d'obligatoire. Elle peut mettre en pause, marquer une option épuisée, ou saisir la commande d'un client qui lui a écrit en privé.
- **Ça tourne mal :** elle doit annuler ; elle voit combien de clients sont touchés, donne la raison, et les clients sont remboursés. Elle est prévenue s'il reste moins de 24 h avant la livraison.

### 7. Cuisine
- **Elle voit :** le total d'abord (« 32 Atassi »), puis le détail (« 12 avec poisson, 5 sans piment »), puis client par client. Une page d'étiquettes à imprimer : prénom, plat, options, référence.
- **Elle fait :** « Je commence à cuisiner » : les commandes passent en préparation. La liste reste lisible sans réseau.

### 8. Livraison ou retrait
- **Elle fait :** livre elle-même, ou confie des commandes à son livreur par un lien ([parcours du livreur](04-livreur.md)). À la remise, on saisit le code du client.
- **Ça tourne mal :** client absent, elle appelle puis marque « absent » ; pas de code, elle marque « livré » et la part se libère après 24 h ; pas de réseau, le code est gardé et vérifié au retour du réseau.

### 9. Argent
- **Elle voit :** « En attente », « Disponible », « Demandé », « Versé ».
- **Elle fait :** « Demander mon argent » : elle voit les frais et le montant exact reçu avant de confirmer.
- **Ça tourne mal :** virement impossible, l'équipe l'appelle, et la somme revient en « Disponible ».

### 10. La semaine suivante
- **Elle voit :** son résultat (« 32 plats vendus, 52 000 F gagnés ») et la date de sa prochaine vente, qui s'ouvrira seule.
- **Pas envie cette semaine :** un bouton « Pas cette semaine », sans raison à donner ; la suivante reprend seule. Pour plus long : « Pause jusqu'au… ».
- **Une semaine différente :** elle change ses plats ou ses jours « Seulement cette semaine ».
- **La veille de l'ouverture :** un rappel avec « C'est bon » et « Pas cette semaine ».

### Sur ordinateur
Les mêmes pages, avec la largeur en plus : un menu fixe à gauche (avec les avis et les problèmes, rangés ailleurs sur téléphone), et deux colonnes quand elles évitent un aller-retour. Pour les commandes d'un jour, la cuisine et la remise sont côte à côte ; sur téléphone, on passe de l'une à l'autre.

## États

### Compte vendeur
```mermaid
stateDiagram-v2
    state "Incomplet" as incomplet
    state "À vérifier" as averifier
    state "À corriger" as acorriger
    state "Validé" as valide
    state "Refusé" as refuse
    state "Suspendu" as suspendu
    [*] --> incomplet
    incomplet --> averifier: envoie sa pièce
    averifier --> valide: équipe valide
    averifier --> acorriger: équipe explique
    acorriger --> averifier: renvoie
    averifier --> refuse: équipe refuse
    valide --> suspendu: équipe suspend
    suspendu --> valide: équipe rétablit
```

### Vente
```mermaid
stateDiagram-v2
    state "Brouillon" as brouillon
    state "Prête" as prete
    state "Ouverte" as ouverte
    state "En pause" as pause
    state "Fermée" as fermee
    state "Terminée" as terminee
    state "Annulée" as annulee
    [*] --> brouillon
    brouillon --> prete: tout est rempli
    prete --> ouverte: compte validé et ouverture
    ouverte --> pause: vendeuse
    pause --> ouverte: vendeuse
    pause --> fermee: heure limite
    ouverte --> fermee: heure limite
    fermee --> terminee: toutes les commandes finies
    ouverte --> annulee: vendeuse
    pause --> annulee: vendeuse
    fermee --> annulee: vendeuse
    terminee --> [*]
    annulee --> [*]
```

### Commande
```mermaid
stateDiagram-v2
    state "À payer (10 min)" as apayer
    state "Expirée" as expiree
    state "Payée" as payee
    state "En préparation" as preparation
    state "En route" as enroute
    state "Prête à retirer" as aretirer
    state "Livrée" as livree
    state "Client absent" as absent
    state "Annulée" as annulee
    [*] --> apayer
    apayer --> payee: paiement confirmé
    apayer --> expiree: délai passé
    payee --> preparation: vendeuse
    payee --> annulee: client ou vendeuse
    preparation --> enroute: livraison
    preparation --> aretirer: retrait sur place
    preparation --> annulee: vendeuse
    enroute --> livree: code ou livré
    aretirer --> livree: code ou livré
    enroute --> absent
    aretirer --> absent
    enroute --> annulee: non livrée
    livree --> [*]
    absent --> [*]
    annulee --> [*]
    expiree --> [*]
```
Une commande annulée après paiement ouvre toujours un remboursement, suivi à part.

## Comment on saura que c'est réussi
À mesurer pendant l'essai avec 3 ou 4 vendeuses :
- première vente préparée en moins de 5 minutes de saisie ;
- aucune question posée à l'équipe pour y arriver ;
- une deuxième vente ouverte la semaine suivante.
