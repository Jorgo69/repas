# Design system

Validé par Jorgo le 2026-12-29, avec les [maquettes](../maquettes/README.md). Complète les [principes UX](principes-ux.md).

## L'idée
**La semaine est notre signature.** Une bande de sept jours montre quand on commande et quand on reçoit. La vendeuse la règle, le client la lit, l'image du statut la reprend : un seul dessin à comprendre, partout.

## Couleurs

| Nom | Valeur | Sert à |
|---|---|---|
| Bissap | `#7A1445` | action principale, jours de commande |
| Maïs | `#F2B705` | jours de livraison, toujours avec un texte foncé |
| Encre | `#2B1220` | texte |
| Encre douce | `#6B5560` | texte secondaire |
| Fond | `#FFFFFF` et `#F7F2F5` | page et blocs |
| Trait | `#DCCFD6` | séparations |
| Réussite | `#14713D` | payé, livré, partage WhatsApp |
| Erreur | `#B3261E` | erreur, toujours avec un mot |

Une couleur n'est jamais seule : un jour de livraison porte aussi le mot « livré », et une légende suit toujours la bande de la semaine.

## Texte
- **Police du téléphone**, sans téléchargement : rapide, et gratuite en forfait.
- Titre 24, sous-titre 18, texte 16, aide 14. Rien sous 14.
- Prix et quantités en chiffres de même largeur, pour s'aligner.

## Espaces et formes
- Espaces : 4, 8, 12, 16, 24, 32.
- Coins : 12 pour les boutons et les champs, 16 pour les blocs.
- Zone à toucher : 48 px de haut minimum.
- Pas d'ombre ni d'animation décorative ; un changement d'état dure 150 ms au plus.

## Composants

| Composant | Règle |
|---|---|
| Bouton principal | un seul par écran, en bas, dit l'action exacte : « Payer 4 590 F » |
| Bouton secondaire | contour, jamais plus visible que le principal |
| Bande de la semaine | sept cases, mêmes couleurs partout |
| Compteur | moins, nombre, plus ; le nombre se tape aussi |
| Choix | toute la ligne se touche, prix à droite |
| Champ | son nom au-dessus, l'exemple en dessous, l'erreur à côté |
| Carte de plat | photo, nom, prix, ce qu'il reste |
| Carte à découvrir | grande photo, nom, prix, vendeuse, date limite pour commander |
| Jours à toucher | le jour choisi est en maïs, couleur de la livraison |
| État | un mot dans une pastille : Payée, En route, Livrée |
| Vide, erreur, hors réseau | une phrase et une action |

## Dans le code, plus tard
Ces valeurs seront des variables CSS, dans un seul fichier partagé par le site (Nuxt) et le back-office (Vue). Une marque ou une couleur se change à un seul endroit.

## La planche
[composants.html](../maquettes/composants.html) montre tous les composants et leurs états, en clair et en sombre. Au lot 2 du [plan](plan-general.md), la page `/design-system` la remplace avec les **vrais** composants.

**Thème :** clair pour tout le monde ([décision 22](decisions/22-accueil-et-fond-clair.md)). Le sombre existe pour qui le choisit : mêmes noms de couleurs, autres valeurs. Le bissap y devient `#B8306F` pour rester lisible.
