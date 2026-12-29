# 19. Trois identifiants sur chaque appel

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** savoir quel appareil appelle, retrouver un incident, et ne jamais faire deux fois la même action.

**Décision :** obligatoires dès la première version.

| En-tête | Répond à | Créé | Obligatoire sur |
|---|---|---|---|
| `X-Device-Id` | quel appareil ? | une fois, à la première visite, puis gardé | tous les appels |
| `X-Request-Id` | quel appel précis ? | à chaque appel, même un nouvel essai | tous les appels |
| `Idempotency-Key` | quelle action voulue ? | une fois par action ; **la même** à chaque nouvel essai | tout ce qui crée ou modifie |

Exemple : Koffi appuie sur « Payer », le réseau coupe, le téléphone réessaie. Même appareil, deux `X-Request-Id`, **une seule** `Idempotency-Key` : une seule commande.

Règles :
- Tous trois sont des UUID. Absent ou mal formé : refus `400`, avant tout traitement.
- `X-Request-Id` revient dans la réponse et suit l'appel partout : journaux, travailleur, mouvements d'argent, traces.
- Même clé et même contenu : même réponse. Même clé et contenu différent : refus `409`. Clé gardée 48 h (réglable), donc plus que les 24 h d'un paiement en attente.
- La clé est liée à l'appareil et à la personne : elle ne permet pas de lire la réponse d'un autre.
- **`X-Device-Id` n'est pas une preuve d'identité**, car il peut être copié. Il sert aux limites, aux alertes et à couper un appareil, jamais à donner un droit.
- Données du navigateur effacées : un nouvel appareil est créé, sans rien bloquer.
- Pages rendues par notre serveur (Google, aperçu WhatsApp) : le serveur du site met ses propres identifiants.
- Seule exception : la confirmation de FedaPay, qui n'envoie pas nos en-têtes. Notre API lui crée un `X-Request-Id`, et son numéro d'événement évite les doublons.

**Raison :** les ajouter après coup obligerait à reprendre tous les appels.

**Option écartée :** l'idempotence seulement sur les paiements.

**Impact :** l'identifiant d'appareil est une donnée personnelle : à inclure dans la déclaration APDP et dans les textes aux utilisateurs.
