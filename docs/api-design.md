# API design

Validé par Jorgo le 2026-12-29. Ce que chaque personne peut demander au système. Les noms sont en anglais, comme dans le [schéma](donnees/README.md) ; les messages affichés sont en français.

## 1. Règles communes

| Sujet | Règle |
|---|---|
| Adresse | `/v1/…` ; une version ne change jamais de façon à casser un écran existant |
| Argent | nombre entier de F CFA : `4590` |
| Dates | UTC avec fuseau ; l'écran affiche l'heure du Bénin |
| Prix | fixés par la vendeuse (nos prix modèles par défaut) ; l'API recalcule le total et ignore celui du téléphone |
| Listes | 20 par page, puis un curseur `next` |
| `X-Device-Id` | obligatoire partout : l'appareil |
| `X-Request-Id` | obligatoire partout : cet appel précis, rendu dans la réponse |
| `Idempotency-Key` | obligatoire sur tout ce qui crée ou modifie ; deux envois donnent une seule action et la même réponse. Détail : [décision 19](decisions/19-identifiants-des-appels.md) |
| Position GPS | toujours dans le corps, jamais dans l'adresse, pour ne pas finir dans les journaux |
| Champs publics | liste fermée : le nom, le numéro et la position d'une vendeuse n'y figurent pas |

## 2. Qui a le droit

| Personne | Preuve | Portée |
|---|---|---|
| Visiteur | aucune | pages publiques |
| Client | jeton secret de sa commande, ou session | ses commandes |
| Vendeuse | session (code reçu), en cookie protégé | sa boutique |
| Livreur | jeton du lien, limité au créneau | les commandes confiées |
| Équipe | mot de passe et code, session séparée | selon ses rôles |

Demander la commande d'un autre répond « introuvable », pas « interdit » : on ne révèle pas qu'elle existe.

## 3. Visiteur et connexion

| Appel | Fait |
|---|---|
| `GET /config` | nom de l'application, villes, frais |
| `POST /search` | « Cette semaine » : plat, jour, ville, position facultative |
| `GET /showcase` | Accueil : catégories et vendeuses qui prennent des commandes, par ville |
| `GET /shops/{slug}` · `GET /sales/{slug}` | boutique · vente, avec ce qu'il reste |
| `GET /landmarks?q=` | repères connus |
| `GET /config` · `GET /categories` | villes ouvertes et règles affichées · catégories |
| `GET /sales/{slug}/image/{status\|link}` | image du statut · aperçu du lien |
| `POST /delivery-quotes` | prix de livraison d'une vente pour un lieu |
| `POST /shops/{slug}/followers` · `POST /follows/confirm` · `POST /follows/stop` | suivre · confirmer · arrêter |
| `POST /sale-dishes/{id}/waiting-list` | « Prévenez-moi » |
| `POST /login-codes` · `POST /sessions` · `DELETE /sessions/current` | recevoir un code · se connecter · sortir |
| `GET /help` · `POST /help-requests` | délai annoncé · « Besoin d'aide » |
| `POST /reports` | signale un plat, une boutique ou un avis |

## 4. Client

| Appel | Fait |
|---|---|
| `POST /orders` | crée la commande et réserve 10 minutes |
| `POST /tracking/{token}/payments` | lance ou relance le paiement ; `url` vide si c'est déjà payé ; `accept_terms` si la vendeuse a saisi la commande |
| `POST /tracking/{token}/payment-check` | demande à l'agrégateur l'état réel du paiement |
| `GET /tracking/{token}` | étapes, total, code de remise ; une fois finie, `reorder` : le panier prêt à recommander |
| `PATCH /tracking/{token}` | lieu, créneau ou options au même prix |
| `PUT /tracking/{token}/position` | ajoute son GPS |
| `POST /tracking/{token}/cancel` | annule à temps ; l'équipe s'occupe du remboursement |
| `POST /tracking/{token}/date-answer` | accepte ou refuse la nouvelle date |
| `POST /tracking/{token}/call-request` | demande à être appelé |
| `POST /tracking/{token}/photos` | photo d'un problème, chiffrée |
| `POST /tracking/{token}/claims` | signale un problème, avec photo |
| `POST /tracking/{token}/rating` | donne son avis |
| `GET /me/orders` | ses commandes, après un code reçu |

## 5. Vendeuse (`/my-shop`)

| Appel | Fait |
|---|---|
| `POST /` · `GET /` · `PATCH /` | ouvre · lit · modifie sa boutique |
| `POST /identity` | envoie sa pièce |
| `POST /payout-accounts` | ajoute un numéro de retrait |
| `POST /files` · `GET /files/{id}` | envoie une photo · suit son contrôle |
| `GET /private-files/{id}/{taille}` | image fermée, par un lien signé de 10 minutes |
| `GET /dish-templates` · `POST /category-proposals` | plats modèles · catégorie manquante |
| `GET, POST, PATCH /dishes` | plats et options |
| `GET, PUT /delivery-prices` · `DELETE /delivery-prices` | ses prix de livraison · revenir à nos modèles |
| `GET, POST, PATCH /weekly-plans` | semaine type |
| `POST /weekly-plans/{id}/skips` · `DELETE …/skips/{week}` | « Pas cette semaine » · annuler ce choix |
| `POST /weekly-plans/{id}/pause` · `…/resume` | pause · reprise |
| `GET, POST, PATCH /sales` | ventes ; `PATCH` = seulement cette semaine |
| `POST /sales/{id}/open` · `pause` · `cancel` | ouvre · met en pause · annule avec la raison |
| `PUT /sales/{id}/sold-out-options` | options épuisées |
| `GET /sales/{id}/orders` | commandes payées et livreurs ; le téléphone en tire le total à cuisiner et les étiquettes, même sans réseau |
| `POST /sales/{id}/orders` | saisit une commande reçue en privé ; le client seul reçoit le lien pour payer |
| `GET /followers` | nombre d'abonnés, jamais leurs adresses |
| `POST /sales/{id}/start-cooking` | passe les commandes en préparation |
| `POST /orders/{id}/ready` · `handover` · `absent` · `called` · `unblock-code` | prête · remise · absent · client rappelé · 5 nouveaux essais |
| `POST /orders/{id}/cancel` | annule une commande |
| `GET /sales/{id}/impact` | clients et somme touchés, avant d'annuler |
| `POST /sales/{id}/date-changes` | propose une autre date à tous les clients d'un jour |
| `POST /sales/{id}/courier-links` · `DELETE /courier-links/{id}` | confie des commandes · coupe le lien |
| `GET /earnings` · `POST /withdrawals` · `POST /withdrawals/{id}/cancel` | mes gains · demander · annuler |
| `GET /claims` · `GET /ratings` | problèmes signalés · avis |
| `POST /claims/{id}/answer` · `POST /ratings/{id}/reply` | répond à un problème · à un avis |

## 6. Livreur (`/courier/{token}`)

| Appel | Fait |
|---|---|
| `GET /` | ses livraisons, de la plus proche à la plus loin |
| `POST /orders/{id}/start` | « Je pars » |
| `POST /orders/{id}/handover` | code du client, ou « livré sans code » |
| `POST /orders/{id}/absent` · `problem` | absent · problème |
| `POST /orders/{id}/position-request` | demande sa position au client |

## 7. Équipe (`/team`)

| Appel | Rôle |
|---|---|
| `POST /sessions` · `GET /todo` | tous : connexion en deux temps, liste « À faire » |
| `GET /shop-reviews` · `POST …/{id}/decision` · `GET …/{id}/document` | vérification |
| `GET /withdrawals`, puis `take` · `sent` · `failed` | finance |
| `GET /refunds`, puis `take` · `sent` · `failed` | finance |
| `POST /proofs` | finance : photo du reçu, chiffrée |
| `GET /payment-issues` · `POST …/{id}/resolve` | finance : double, tardif, montant différent |
| `GET /cash` · `POST /cash-checks` · `POST /fund-recoveries` | finance : situation · contrôle · nos fonds sont revenus |
| `POST /money-corrections` | administrateur seul |
| `GET /orders` · `POST /orders/{id}/cancel` | support ; `left=1` : payées, jamais remises |
| `GET /claims` · `POST /claims/{id}/decision` | support |
| `GET /shops/{id}/impact` | ce qu'une suspension touche |
| `GET /help-requests` · `POST …/{id}/answer` | support |
| `POST /dishes/{id}/hide` | support ; un avis se retire par le contrôle des contenus |
| `POST /files` | catalogue : photo d'un plat modèle, publiée sans attendre |
| `GET /moderation` · `POST …/{id}/decision` | support : photos et textes à vérifier |
| `GET, POST, PATCH /blocked-terms` · `POST /blocked-terms/test` | administrateur : mots interdits · essayer un texte |
| `GET, POST, PATCH /categories` · `dish-templates` | catalogue |
| `GET, POST, PATCH /landmarks` · `cities` · `delivery-tiers` | administrateur |
| `GET, POST /settings` | administrateur : ajoute une valeur, n'écrase jamais |
| `GET /shops?q=` · `GET /shops/{id}/dishes` | vérification, support |
| `POST /shops/{id}/suspend` · `restore` | administrateur |
| `GET, POST, PATCH /staff` · `GET /audit-logs` | administrateur |

Un remboursement se crée depuis une annulation, une réclamation ou un paiement à voir. **Aucun appel ne demande un remboursement à FedaPay.**

## 8. FedaPay
Seul appel sans nos en-têtes ; l'API lui crée un `X-Request-Id`.

`POST /webhooks/fedapay` : vérifie la signature, enregistre, répond tout de suite, puis traite.

## 9. Les erreurs
Toujours la même forme, avec une phrase affichable telle quelle :

```json
{
  "error": {
    "code": "sold_out",
    "message": "Il ne reste que 1 Atassi.",
    "fields": { "items.0.quantity": "Maximum 1" },
    "request_id": "0194a7c2-…"
  }
}
```

| Réponse | Sens | Exemples de `code` |
|---|---|---|
| 400 | en-tête absent ou mal formé | `missing_device_id`, `missing_request_id`, `missing_idempotency_key` |
| 401 | se reconnecter | `session_expired` |
| 403 | rôle insuffisant | `role_required` |
| 404 | introuvable ou pas à vous | `not_found` |
| 409 | la situation a changé | `sold_out`, `sale_closed`, `already_taken`, `wrong_step`, `changed_meanwhile`, `key_reused` |
| 410 | lien éteint | `link_expired` |
| 422 | saisie à corriger | `invalid_fields`, `too_far`, `limit_per_customer`, `wrong_code`, `contact_not_allowed` |
| 429 | trop d'essais | `slow_down`, avec le délai |
| 503 | service en panne | `payment_unavailable` |

`request_id` reprend `X-Request-Id` et permet au support de retrouver l'incident.

## 10. Routes sensibles

### Limites d'appels
Valeurs de départ, réglables. Une limite dépassée répond `429` avec le délai d'attente. Comme un appareil peut mentir sur son `X-Device-Id`, chaque route compte aussi par contact, compte, commande ou adresse internet.

| Route | Limite | Contre quoi |
|---|---|---|
| Demande de code | 3 par contact en 15 min ; 10 par appareil et 30 par adresse internet par heure | SMS payants gaspillés, harcèlement |
| Essai d'un code de connexion | 5, puis nouveau code | deviner le code |
| Connexion de l'équipe | 5 par compte en 15 min, puis attente et alerte | vol d'accès |
| Création de commande | 10 par appareil et 5 par numéro par heure ; 2 réservations non payées à la fois par numéro | bloquer tout le stock sans payer |
| Lancer un paiement | 5 par commande en 10 min | demandes de paiement répétées |
| Code de remise | 5 par commande, puis la vendeuse débloque, 2 fois au plus | deviner le code |
| Lien de suivi ou de livreur inconnu | 20 par adresse internet en 10 min | chercher des liens au hasard |
| Demande de retrait | 1 ouverte à la fois, 10 essais par heure | erreurs, abus |
| Changer le numéro de retrait | 2 par jour, nouveau code exigé, retraits bloqués 24 h, vendeuse prévenue | détourner l'argent |
| Envoi de pièce ou de photo | 20 par heure, 5 Mo, images seulement | remplir l'espace |
| Aide, réclamation, « Demander sa position » | 5 par commande et par jour | messages en masse |
| Signaler | 1 par contenu, 10 par appareil et par jour | faire masquer une concurrente |
| Commande saisie par la vendeuse | 30 par heure, 5 par numéro | SMS à des inconnus |
| Suivre, « Prévenez-moi » | 10 par appareil, 5 par email, par heure | emails à des inconnus |
| Pages publiques et recherche | 120 par minute et par adresse internet | copie du site ; large, car des téléphones partagent la même adresse |
| Confirmation FedaPay | aucune limite, signature obligatoire | ne perdre aucun paiement |

### Deux actions au même moment
La base tranche toujours, jamais l'écran. Le perdant reçoit `409` et une phrase claire.

| Situation | Règle | Le second voit |
|---|---|---|
| Deux clients valident le dernier plat | une seule opération : « prends 1 si pris + 1 ≤ maximum » | « Ce plat vient d'être épuisé », avec « Prévenez-moi » |
| Une commande de plusieurs plats, un seul manque | tout est réservé, ou rien | ce qui manque, son panier est gardé |
| Le client paie quand sa réservation expire | la commande est verrouillée ; la portion est reprise s'il en reste | sinon, la liste de l'équipe |
| Deux confirmations du même paiement | la première compte | rien |
| Le client annule pendant que la vendeuse lance la cuisine | la première action gagne | « La préparation a commencé » ou « Commande annulée » |
| Le client modifie à l'heure limite | l'heure de l'API décide | « Les commandes sont fermées » |
| La vendeuse baisse le maximum sous le nombre déjà pris | refusé | « 12 déjà commandés, minimum 12 » |
| Deux demandes de retrait ensemble | gains verrouillés, une seule demande ouverte | « Une demande est déjà en cours » |
| Deux membres prennent le même retrait ou remboursement | le premier le prend | « Déjà pris par Awa » |
| Livreur et vendeuse valident la même remise | une seule remise, un seul mouvement d'argent | « Déjà livrée » |
| Deux membres modifient la même fiche | la version lue est comparée | « Modifiée entre-temps, rechargez » |

**À tester obligatoirement** : 50 clients pour 1 portion, un seul l'obtient ; la même action envoyée 10 fois, un seul effet ; deux retraits simultanés, un seul passe.

## 11. Exemple : commander

`expected_total` est le total affiché au client : s'il a changé entre-temps, l'API refuse avec le nouveau. En développement seulement, `POST /simulated-payments/{reference}` rejoue la réponse de l'agrégateur.

Envoi de `POST /v1/orders` :
```http
X-Device-Id: 0194a7c0-…
X-Request-Id: 0194a7c2-…
Idempotency-Key: 0194a7c1-…
```
```json
{
  "sale": "atassi-chez-afi-9-janvier",
  "slot_id": "01JG…",
  "items": [{ "sale_dish_id": "01JG…", "quantity": 2, "option_ids": ["01JG…"] }],
  "mode": "delivery",
  "place": { "description": "Portail bleu, en face de la pharmacie", "landmark_id": "01JG…" },
  "customer": { "name": "Koffi", "phone": "0197000000", "email": null },
  "accepted_terms": "2027-01"
}
```
Réponse `201` :
```json
{
  "reference": "WD-2027-000123",
  "tracking_token": "…",
  "status": "to_pay",
  "reserved_until": "2027-01-08T10:10:00Z",
  "amounts": { "dishes": 4000, "delivery": 500, "payment_fee": 188, "total": 4688 }
}
```
