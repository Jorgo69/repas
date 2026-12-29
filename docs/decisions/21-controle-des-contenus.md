# 21. Contrôle des photos et des textes

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** une photo peut montrer un numéro, un contenu choquant ou venir d'une autre vendeuse. Elle peut aussi peser 5 Mo et contenir la position de la maison.

## Une photo, du téléphone au public

```mermaid
flowchart TD
    A[Photo choisie] --> B[Réduite sur le téléphone à 1600 px]
    B --> C{Vraie image JPEG, PNG ou WebP ?}
    C -- non --> D[Refusée, avec la raison]
    C -- oui --> E[Redessinée : position, date et contenu caché disparaissent]
    E --> F[Analyse chez nous]
    F --> G{Résultat}
    G -- rien --> H[Publiée en trois tailles]
    G -- numéro, lien ou QR lisible --> I[Refusée : reprenez la photo sans numéro]
    G -- doute ou panne --> J[En vérification par l'équipe]
```

**En attendant**, le plat reste en vente avec son ancienne photo ou celle du plat modèle. Une vérification ne bloque jamais une vente.

## Poids

| Taille | Largeur | Poids visé | Sert à |
|---|---|---|---|
| petite | 320 px | 15 Ko | listes |
| moyenne | 800 px | 60 Ko | page du plat |
| grande | 1280 px | 120 Ko | grands écrans |

- Format WebP. La qualité baisse par paliers jusqu'au poids visé, sans descendre sous un minimum lisible.
- La petite est prête tout de suite, les autres en arrière-plan. Tout faire à l'envoi coûterait 8 à 12 s d'attente.
- L'original est effacé une fois les tailles prêtes.
- L'image de partage est créée par nous en JPEG, sans aucun numéro.

## Ce qu'on cherche

| Dans | On cherche | Résultat |
|---|---|---|
| Photo | numéro, email, lien, QR code | refusée si lisible, sinon vérification |
| Photo | nudité, violence | vérification, jamais publiée avant |
| Photo | déjà utilisée par une autre boutique, ou déjà retirée | vérification |
| Texte | numéro, même en lettres, coupé, en émojis, avec O pour 0 | refusé, le message s'affiche en écrivant |
| Texte | mots des listes de l'équipe, en français et langues locales | refusé, vérification ou simplement noté, selon le mot |

- **Textes contrôlés :** boutique, plat, options, avis, réponses, raison d'annulation montrée au client.
- **Non contrôlés :** l'indication du lieu, les réclamations et les demandes d'aide : un numéro peut y être utile et ils ne sont pas publics.
- **Restent permis :** prix, quantités, dates, heures, références.
- **Photos privées** (pièce, réclamation, preuve) : nettoyées, jamais publiques. La pièce garde une taille lisible.

## L'humain tranche
- Les premières photos sont vues par l'équipe pendant la validation du compte ([décision 14](14-validation-des-vendeurs.md)).
- Tout le monde peut signaler un plat, une boutique ou un avis. À 3 signalements de comptes différents, il est masqué en attendant l'équipe. Un signalement sans compte part aussi à l'équipe, mais ne masque rien : un appareil s'invente.
- À 3 essais de coordonnées en 24 h, l'équipe est prévenue. La trace ne garde jamais le texte refusé.
- L'auteur reçoit toujours la raison. Tous les seuils sont réglables.

## Outils
- libvips : nettoyage et tailles.
- PaddleOCR (Apache 2.0) : texte posé sur la photo. Tesseract, prévu d'abord, a lu 1 numéro sur 5 dans nos essais ; PaddleOCR, 5 sur 5.
- zbar : QR codes. nsfwjs (MIT) : nudité.

Tout tourne chez nous, sans abonnement, dans un service séparé (`services/analyse`) qui n'a pas accès à Internet. Mesuré sur le poste : 370 Mo de mémoire, 5 à 6 s par photo, en arrière-plan.

**À régler avant l'ouverture :** le seuil de nudité (75 sur 100) sur de vraies photos de plats. La violence n'est pas détectée : les signalements et l'équipe s'en chargent.

**Raison :** un numéro sur une photo fait payer hors de Wadu, sans protection pour personne.

**Option écartée :** relire chaque photo à la main avant publication ; l'équipe ne suivrait pas.

**Limites connues :** un numéro écrit à la main ou très stylisé peut échapper à la lecture ; les signalements et l'équipe complètent.
