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
