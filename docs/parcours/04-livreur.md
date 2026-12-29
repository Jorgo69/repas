# Parcours du livreur

Validé par Jorgo le 2026-12-29.

**Qui est-ce ?** La vendeuse elle-même, son livreur habituel, ou un zémidjan pris pour la journée. Dans la première version, c'est toujours la vendeuse qui le choisit et le paie ([décision 05](../decisions/05-livraison.md)).

**Objectif :** trouver chaque client sans appeler trois fois, sans compte ni application.

```mermaid
flowchart TD
    A[La vendeuse choisit les commandes à confier] --> B[Lien envoyé par WhatsApp]
    B --> C[Liste des livraisons, la plus proche d'abord]
    C --> D[Je pars chez ce client]
    D --> E{Position GPS présente ?}
    E -- oui --> F[Itinéraire ouvert dans Google Maps]
    E -- non --> G[Repère connu et indication]
    F --> H[Indication pour trouver la porte]
    G --> H
    H --> I{Trouvé ?}
    I -- non --> J[Appeler le client]
    J --> K{Il répond ?}
    K -- oui --> L[Code du client saisi]
    K -- non --> M[Client absent]
    I -- oui --> L
    L --> N[Livraison suivante]
    M --> N
    N --> C
```

## Étapes

### 1. Recevoir ses livraisons
- **La vendeuse :** coche des commandes, met le nom et le numéro du livreur, et envoie le lien. Avec deux livreurs, elle fait deux liens.
- **Il voit :** « 8 livraisons, samedi 12 h à 15 h ». Rien à installer.

### 2. Choisir l'ordre
- Les livraisons sont rangées de la plus proche à la plus loin. Il peut suivre un autre ordre.
- Celles sans GPS sont placées d'après leur repère connu et marquées « lieu approximatif ».

### 3. Trouver le client
- **Toujours :** l'indication en grand (« portail bleu, en face de la pharmacie »), le repère, le prénom et le bouton « Appeler ».
- **Si le GPS est présent :** le bouton « Itinéraire » ouvre Google Maps sur le point exact.
- **S'il est absent :** le bouton « Demander sa position » envoie au client un lien à ouvrir pour la partager.
- « Je pars » prévient le client : sa commande passe « en route ».

### 4. Remettre
- **Il fait :** demande le code et le saisit. Tout est déjà payé : il n'encaisse rien.
- **Sans code :** « Livré sans code » ; la part de la vendeuse se libère après 24 h sans problème signalé.

### 5. Finir
- **Il voit :** « 8 sur 8 livrées ». Les adresses et les numéros disparaissent, puis le lien s'éteint.

## Ce qui peut mal tourner

| Cas | Réponse |
|---|---|
| Pas de réseau | la liste et les indications restent lisibles ; les codes sont vérifiés au retour du réseau |
| Indication incompréhensible | il appelle ; la vendeuse voit la commande marquée « introuvable » |
| Client absent | il appelle, marque « absent », et la vendeuse décide de la suite du plat |
| Position GPS fausse | l'indication et l'appel priment |
| Plat renversé ou panne | « J'ai un problème » prévient la vendeuse, qui confie la commande à un autre ou rembourse |
| Téléphone perdu ou lien transmis | la vendeuse coupe le lien en un clic |

## Plus tard
- Les livreurs de la plateforme, avec leur compte, leur validation et leurs gains.
- La position du livreur en direct sur une carte pour le client ([décision 11](../decisions/11-perimetre-premiere-version.md)).
