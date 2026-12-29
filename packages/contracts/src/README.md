# src

Code généré et sa porte d'entrée.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `action.ts` | Lance une action et garde son erreur, pour l'afficher à côté du bon champ. | Ibra Le Jorgo | 29 Décembre 2026 |
| `call.test.ts` | Appel commun : identifiants, nouvel essai avec la même clé, erreurs lisibles. | Ibra Le Jorgo | 29 Décembre 2026 |
| `call.ts` | Le seul endroit qui appelle l'API : identifiants de l'appel, nouvel essai sans double action, erreurs lisibles (décision 19). | Ibra Le Jorgo | 29 Décembre 2026 |
| `contact.test.ts` | La détection de l'écran donne la même réponse que l'API, sur les mêmes cas. | Ibra Le Jorgo | 29 Décembre 2026 |
| `contact.ts` | Trouve un numéro, un email ou un lien pendant la frappe. Même règle que l'API (ContactDetector.php), vérifiée sur les mêmes cas. | Ibra Le Jorgo | 29 Décembre 2026 |
| `index.head.txt` | Porte d'entrée des appels à l'API. Écrit par scripts/contrat.sh. | Ibra Le Jorgo | 29 Décembre 2026 |
| `index.ts` | Porte d'entrée des appels à l'API. Écrit par scripts/contrat.sh. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
