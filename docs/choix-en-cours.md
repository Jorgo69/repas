# Choix faits pendant la construction

| Date | Lot | Question | Choix | Raison |
|---|---|---|---|---|
| 2026-12-29 | 1 | Le dépôt est public | étude des services existants, points juridiques et journal gardés hors du dépôt | rien d'utile au code, sensible à publier |
| 2026-12-29 | 1 | Un README par dossier, sans oubli | inventaires écrits par un script depuis l'en-tête des fichiers, vérifiés par la CI | une règle tenue à la main finit oubliée |
| 2026-12-29 | 1 | Sévérité de PHPStan | niveau 8 | attrape les oublis de valeur vide sans alourdir le code |
| 2026-12-29 | 3 | Une action coupée entre l'écriture et la réponse | l'action et sa réponse s'écrivent dans la même transaction | sinon un nouvel essai pourrait agir deux fois |
| 2026-12-29 | 3 | Rôles de l'équipe | table `staff_roles` simple, sans paquet extérieur | cinq rôles fixes suffisent |
| 2026-12-29 | 3 | Sessions | table `sessions` ajoutée au schéma, jeton gardé seulement sous forme d'empreinte | couper un accès tout de suite, sans jeton lisible en base |
| 2026-12-29 | 3 | SMS en local | faux SMS dans la boîte d'essai, fournisseur réel à brancher | aucun fournisseur choisi |
| 2026-12-29 | 3 | Frais de paiement | 2 % au départ, réglable | tarif de FedaPay à confirmer |
| 2026-12-29 | 4 | Lire un numéro sur une photo | PaddleOCR à la place de Tesseract | 5 numéros lus sur 5 au lieu de 1 |
| 2026-12-29 | 4 | Télémétrie d'une dépendance | version épinglée sans télémétrie, service sans accès à Internet | aucune photo ni trace ne sort |
| 2026-12-29 | 4 | Signalements qui masquent | seuls les comptes connectés comptent | un appareil s'invente, une concurrente pourrait tout masquer |
| 2026-12-29 | 4 | Seuil de nudité | 75 sur 100, réglable, à revoir sur de vraies photos | un doute ne bloque jamais une vente |
| 2026-12-29 | 5 | La même pièce d'identité sert à deux comptes | l'équipe est prévenue, rien n'est bloqué | deux personnes d'une famille peuvent se tromper ; une fraude se voit |
| 2026-12-29 | 5 | Valider un compte | le bouton s'active après l'ouverture de la pièce, et chaque ouverture est notée | on ne valide pas sans regarder |
| 2026-12-29 | 5 | Photo de pièce floue | un conseil sur le téléphone, jamais un blocage | certains téléphones font des photos douces mais lisibles |
| 2026-12-29 | 5 | Options retirées d'un plat | archivées, pas effacées | une commande passée garde ses choix |
| 2026-12-29 | 5 | Prix inhabituel d'un plat | confirmation sous 200 F et au-dessus de 20 000 F | un zéro oublié ou en trop |
| 2026-12-29 | 5 | Positions des repères de départ | relevées sur une carte, à vérifier avant l'ouverture | elles fixent le prix de la livraison |
| 2026-12-29 | 6 | Serveur arrêté à l'heure d'ouverture | la vente s'ouvre avec du retard, dès le retour | une vente promise ne disparaît pas |
| 2026-12-29 | 6 | Vendeuse qui ne revient plus | deux ouvertures sans la voir mettent sa semaine en pause, avec un message | ne pas faire attendre des clients pour rien |
| 2026-12-29 | 6 | Compte pas encore validé | la vente attend ; si l'heure limite passe, on prépare la semaine suivante | elle prépare tout sans attendre notre réponse |
| 2026-12-29 | 6 | Une seule vente préparée d'avance | la suivante se prépare à l'ouverture de la précédente | changer sa semaine reste simple |
| 2026-12-29 | 6 | Distance montrée au client | arrondie | elle ne permet pas de situer la cuisine |
| 2026-12-29 | 6 | Enregistrer pendant l'envoi d'une photo | le bouton attend la fin de l'envoi | sinon la photo se perd sans un mot |
| 2026-12-29 | 7 | Frais de paiement | 4 % du total débité au départ, au lieu de 2 %, réglable | mesuré sur le compte d'essai FedaPay ; à confirmer avant l'ouverture |
| 2026-12-29 | 7 | Qui ajoute les frais | l'API calcule le même total que FedaPay, qui les ajoute au client | le client voit le vrai total avant de payer |
| 2026-12-29 | 7 | Paiement refusé puis relancé | un seul lien par commande tant qu'il est valable | chez FedaPay, un refus peut réussir ensuite : deux liens feraient payer deux fois |
| 2026-12-29 | 7 | Paiement confirmé trop tard | la commande passe s'il reste des plats, sinon la somme est notée comme due au client | l'équipe la rend à la main |
| 2026-12-29 | 7 | Réserver sans payer | deux commandes au plus par numéro, trois réservations par commande | personne ne bloque les plats d'une vendeuse |
| 2026-12-29 | 7 | Lien de suivi retrouvé par le client | calculé à partir de la commande avec notre clé, jamais gardé en clair | une copie de la base ne donne aucun lien |
| 2026-12-29 | 7 | Prévenir la vendeuse d'une commande payée | un seul message par vente, à la première | 40 commandes ne font pas 40 SMS payants |
| 2026-12-29 | 8 | Total à cuisiner et étiquettes | calculés dans le téléphone à partir des commandes | ils restent lisibles et justes sans réseau |
| 2026-12-29 | 8 | La vendeuse livre elle-même | elle ouvre la même page que le livreur | une seule page à apprendre |
| 2026-12-29 | 8 | Remise sans code ou client absent | possible seulement à partir du jour prévu ; l'argent se libère après 24 h | sinon on se ferait payer un plat pas encore cuisiné |
| 2026-12-29 | 8 | Code bloqué | la vendeuse redonne 5 essais, deux fois au plus | au-delà, un code à 4 chiffres se devinerait |
| 2026-12-29 | 8 | Client absent qui revient | son code marche encore | le plat est payé, il est à lui |
| 2026-12-29 | 8 | Demander la position du client | un seul message par commande | un SMS coûte |
| 2026-12-29 | 8 | Plats payés jamais remis | la vendeuse est prévenue une heure après la fin du créneau | un oubli se rattrape le jour même |
| 2026-12-29 | 8 | Fin du lien du livreur | 12 heures après le dernier créneau | une livraison finit parfois tard |
| 2026-12-29 | 9 | Vrai coût d'un envoi | la finance l'écrit ; la différence avec les frais annoncés va dans notre part | la vendeuse reçoit toujours la somme promise |
| 2026-12-29 | 9 | Numéro entier d'une vendeuse ou d'un client | visible seulement par le membre qui a pris la demande | moins de regards, et chaque accès est noté |
| 2026-12-29 | 9 | Remboursement impossible à envoyer | la somme reste due, un autre membre reprend | la dette ne disparaît jamais |
| 2026-12-29 | 9 | Paiement en retard ou en double | le remboursement s'ouvre seul, l'envoi reste à la main | personne n'est oublié |
| 2026-12-29 | 9 | Contrôle de caisse | plusieurs par jour possibles, un écart demande une explication | rien n'est corrigé en silence |
| 2026-12-29 | 9 | Correction d'argent | administrateur seul, l'écart passe dans notre part | jamais sur l'argent d'une vendeuse |
| 2026-12-29 | 9 | Essais de demande de retrait | 10 par heure au lieu de 5 par jour | une erreur de frappe ne bloque pas jusqu'au lendemain |
| 2026-12-29 | 9 | Numéro utilisé pour rembourser | celui de la commande | l'agrégateur ne nous donne pas toujours celui qui a payé |
| 2026-12-29 | 10 | Client qui annule à temps | tout rendu, sauf les frais de paiement | décision 02 ; la somme se lit avant de confirmer |
| 2026-12-29 | 10 | Vendeuse qui annule, ou plat jamais remis | tout rendu, frais compris, à la charge de la vendeuse | le client n'y est pour rien |
| 2026-12-29 | 10 | Nouvelle date | par jour entier, 14 jours au plus, réponse sous 12 h ; sans réponse, remboursé | le silence ne vaut jamais un accord |
| 2026-12-29 | 10 | Modifier une commande | seulement au même prix | aucun paiement ni remboursement en plus |
| 2026-12-29 | 10 | Vendeuse d'accord avec le client | accepté tout de suite, sans l'équipe | le client attend moins |
| 2026-12-29 | 10 | Part de commission sur une somme rendue | rendue aussi, en proportion | nous ne gagnons rien sur un plat remboursé |
| 2026-12-29 | 10 | Remboursement après un retrait | le solde passe sous zéro, les ventes suivantes le couvrent | on ne réclame rien à la vendeuse |
| 2026-12-29 | 10 | Client malade | boutique suspendue tout de suite, l'équipe vérifie | la santé passe avant les ventes |
| 2026-12-29 | 10 | Délai pour se plaindre | 21 jours, réglable | assez long, sans laisser l'argent en suspens pour toujours |
| 2026-12-29 | 10 | Avis | une commande reçue, un avis, prénom seul ; jamais sur sa propre boutique | pas de faux avis |
| 2026-12-29 | 10 | Action refusée à mi-chemin | rien n'est gardé en base ; le compteur du code de connexion vit hors de la base | une erreur ne laisse jamais une moitié d'action |
| 2026-12-29 | 11 | Commande saisie par la vendeuse | le lien part au client seul, par email, sinon SMS ; la vendeuse ne le voit pas | il ouvre le code de remise : elle pourrait se libérer l'argent sans livrer |
| 2026-12-29 | 11 | Temps pour payer cette commande | 2 h, réglable, sans dépasser l'heure limite de la vente | le client doit d'abord lire son message |
| 2026-12-29 | 11 | Accord aux conditions | donné par le client, avant de payer | personne n'accepte à la place d'un autre |
| 2026-12-29 | 11 | « Prévenez-moi » | tous ceux qui attendent sont prévenus ensemble, une fois | décision 17 : le premier qui paie l'obtient |
| 2026-12-29 | 11 | Déjà abonné | même réponse à l'écran que pour un nouveau | on ne peut pas savoir qui suit qui |
| 2026-12-29 | 11 | Vieux lien de confirmation | ne marche plus après un arrêt | un arrêt reste un arrêt |
| 2026-12-29 | 11 | Recommander | les plats encore au menu, composés pareil ; prix du jour | un choix épuisé écarte le plat, et on le dit |
| 2026-12-30 | 12 | Sauvegardes | toutes les 15 min, chiffrées avec une clé à part ; 2 jours complets, puis une par jour pendant 30 jours | perdre au plus 15 minutes |
| 2026-12-30 | 12 | Restauration | toujours dans une base neuve, la bascule se fait à la main | rien n'est jamais écrasé |
| 2026-12-30 | 12 | Ménage de nuit | photos jamais utilisées après 2 jours, traces d'envoi après 180 jours | ne garder que ce qui sert |
| 2026-12-30 | 12 | Alertes techniques | dans « À faire », et un email par panne et par jour aux administrateurs | être prévenu sans être noyé |
| 2026-12-30 | 12 | SMS en ligne sans fournisseur | l'envoi échoue et se voit | un SMS perdu en silence serait pire |
| 2026-12-30 | 12 | Limite d'appels des pages publiques | comptée par visiteur, même quand le site rend la page | sinon tous partagent la même limite |
| 2026-12-30 | 12 | Vente ou boutique introuvable | vraie page 404 | Google n'enregistre pas nos erreurs |
| 2026-12-30 | 12 | Alertes npm restantes | dans les outils de construction seulement, absents de l'image du site | à relire à chaque mise à jour de Nuxt |
| 2026-12-30 | 12 | Photos des plats d'essai | 25 photos libres de Wikimedia Commons, presque toutes de plats béninois, auteurs cités | juger les écrans comme en vrai |
| 2026-12-30 | 12 | Choix des plats d'essai | différents pour chaque plat et chaque vendeuse, aucun pour certains | les mêmes partout faisaient croire que le site les imposait |
| 2026-12-30 | 13 | Vente finie, plats encore au panier | ils en sortent seuls, avec un message | on ne laisse pas espérer un plat impossible |
| 2026-12-30 | 13 | Ville choisie | retenue dans un cookie du site, un an | l'accueil arrive déjà trié, sans demander à nouveau |
| 2026-12-30 | 13 | Bouton quand un choix manque | « Choisissez : Gari », avec le nom écrit par la vendeuse | « votre » ne va pas avec tous les noms, comme « Avec » ou « À retirer » |
| 2026-12-30 | 13 | Titre de la page d'une vente | le nom de la boutique | la liste des plats en titre prenait quatre lignes sur téléphone ; elle reste dans l'aperçu WhatsApp |
| 2026-12-30 | 13 | « Bientôt fermé » | moins de 24 heures avant la fin des commandes | assez court pour décider, assez long pour être vu |
| 2026-12-30 | 13 | « Vendeuses bien notées » | 4 sur 5 ou plus, s'il y en a au moins trois ; sinon « Les vendeuses » | au lancement, personne n'a encore d'avis |
| 2026-12-30 | 13 | Ordre des vendeuses | la note est pondérée par le nombre d'avis | un seul 5 sur 5 ne passe pas devant quarante bons avis |
| 2026-12-30 | 13 | Bouton « Payer » | toujours actif : il nomme ce qui manque au lieu d'être gris | un bouton gris n'explique rien |
| 2026-12-30 | 13 | « Mes commandes » | « En cours » d'abord, puis « Passées » | on vient surtout voir ce qui arrive |
| 2026-12-30 | 13 | Accueil vendeuse | quatre chiffres : commandés, disponible, avis, abonnés ; cachés tant que la première vente n'est pas prête | avant, seules les étapes à finir comptent |
| 2026-12-30 | 13 | Pièce et numéro de retrait | dans l'espace vendeuse, avec son menu | on y revient depuis la boutique sans perdre ses repères |
| 2026-12-30 | 13 | Champ numéro | une lettre n'entre pas, dix chiffres au plus, et on dit quoi corriger (« Ajoutez 01 devant ») | un numéro faux envoie le code ou l'argent ailleurs |
| 2026-12-30 | 13 | Numéro ou email | deux boutons, puis un seul champ fait pour ce choix, à la connexion et dans l'aide | un champ qui accepte les deux n'aide ni le clavier ni la personne |
| 2026-12-30 | 13 | Numéro reçu par l'API | refusé s'il contient une lettre | la librairie change les lettres en chiffres : `0197abc000` devenait un vrai numéro |
| 2026-12-30 | 13 | Numéros acceptés | du Bénin seulement, validé par Jorgo ; un client à l'étranger se connecte par email | Mobile Money paie au Bénin, et un SMS vers l'étranger coûte plus cher |
| 2026-12-30 | 13 | Bouton de commande | toujours « Payer », jamais « Choisissez un jour » ; trop tôt, tout ce qui manque passe en rouge et une alerte reste près du bouton | demande de Jorgo : on appuie sur un bouton connu sans le lire (loi de Jakob) |
| 2026-12-30 | 13 | Moment de l'erreur | dès qu'on quitte un champ vide ou qu'on le saute, pas à la fin ; « Obligatoire » se voit au départ | demande de Jorgo : ne pas laisser faire tout le parcours pour dire non ensuite |
| 2026-12-30 | 13 | Icône du bouton « Payer » | un portefeuille, plus de cadenas | demande de Jorgo : le cadenas se lit « bouton bloqué », même quand tout est rempli |
| 2026-12-30 | 13 | Lieu introuvable | noté après 2 secondes sans taper, sans dire qui l'a cherché | l'équipe apprend ce qui manque, sans suivre personne |
