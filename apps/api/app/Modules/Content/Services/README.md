# Services

Calculs et règles réutilisés par plusieurs classes du module.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `ContactDetector.php` | Trouve un numéro, un email ou un lien dans un texte, même déguisé : en lettres, coupé, en émojis, avec O pour 0. Mêmes cas que l'écran (tests/fixtures/contact-cases.json). | Ibra Le Jorgo | 29 Décembre 2026 |
| `ContentTodo.php` | Contenus à vérifier, dans la liste « À faire ». | Ibra Le Jorgo | 29 Décembre 2026 |
| `FileSubject.php` | Vérification d'une photo par l'équipe. | Ibra Le Jorgo | 29 Décembre 2026 |
| `HttpImageAnalysis.php` | Appelle notre service d'analyse, sur le réseau interne. | Ibra Le Jorgo | 29 Décembre 2026 |
| `ImageFindings.php` | Ce que l'analyse a trouvé dans une image. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Images.php` | Redessine et allège une image. Tout ce qui n'est pas l'image disparaît : position, date, contenu caché (décision 21). | Ibra Le Jorgo | 29 Décembre 2026 |
| `Moderation.php` | File des contenus à vérifier : y ajouter, y décider. | Ibra Le Jorgo | 29 Décembre 2026 |
| `PersonSubject.php` | Personne signalée parce qu'elle essaie souvent d'écrire ses coordonnées. L'équipe en prend connaissance. | Ibra Le Jorgo | 29 Décembre 2026 |
| `Photos.php` | Range les fichiers : en attente et privés sur un disque fermé, publics seulement une fois acceptés. | Ibra Le Jorgo | 29 Décembre 2026 |
| `TextGuard.php` | Contrôle les textes publics avant de les garder : coordonnées et mots de la liste (décision 21). | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
