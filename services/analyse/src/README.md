# src

Le service et ses tests.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `analyse.test.js` | Vraies images dessinées pour le test : numéro lisible, QR code, photo sans texte. | Ibra Le Jorgo | 29 Décembre 2026 |
| `nudity.js` | Estime la nudité d'une image avec le modèle libre de nsfwjs (MIT), fourni dans le paquet : rien n'est téléchargé. | Ibra Le Jorgo | 29 Décembre 2026 |
| `qrcodes.js` | Lit les QR codes d'une image avec zbar, lancé à part et arrêté s'il traîne. | Ibra Le Jorgo | 29 Décembre 2026 |
| `server.js` | Petit service interne : reçoit une image déjà nettoyée par l'API, rend ce qu'elle contient. Ne garde rien. | Ibra Le Jorgo | 29 Décembre 2026 |
| `text.js` | Lit le texte posé sur une photo avec les modèles libres de PaddleOCR (Apache 2.0), fournis dans le paquet. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
