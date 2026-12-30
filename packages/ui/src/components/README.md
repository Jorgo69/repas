# components

Un fichier par composant, préfixe `Ui`. Tous se voient sur la page `/design-system`.

<!-- inventaire : écrit par scripts/readmes.mjs -->
| Fichier | Rôle | Auteur | Date |
|---|---|---|---|
| `UiButton.vue` | Bouton. Sur un appel en cours, il attend la réponse : un second appui est impossible. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiCard.vue` | Bloc encadré qui regroupe ce qui va ensemble. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiChoice.vue` | Une ligne à cocher : toute la ligne se touche, le prix est à droite. Case, choix unique ou interrupteur. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiCodeInput.vue` | Champ pour un code reçu par email ou SMS. Le téléphone le propose tout seul ; un code collé avec des espaces est accepté. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiCounter.vue` | Compteur : moins, nombre, plus. Le nombre se tape aussi, et reste toujours entre les limites. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiDayPicker.vue` | Jours de livraison à toucher, sur une ligne qui glisse. Le jour choisi est en maïs, couleur de la livraison partout ailleurs. | Ibra Le Jorgo | 30 Décembre 2026 |
| `UiDialog.vue` | Fenêtre par-dessus la page : au centre pour confirmer, en bas pour choisir. Garde le clavier à l'intérieur et se ferme avec Échap. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiDishCard.vue` | Un plat à découvrir : grande photo d'abord, puis nom, prix, vendeuse et date limite pour commander. | Ibra Le Jorgo | 30 Décembre 2026 |
| `UiDishRow.vue` | Un plat dans une liste : photo, nom, vendeuse, ce qu'il reste et le prix. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiEmpty.vue` | Écran vide ou en erreur : une phrase, une explication et une action. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiField.vue` | Entoure un champ : son nom au-dessus, l'aide ou l'erreur en dessous, reliés pour les lecteurs d'écran. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiInput.vue` | Champ de texte, avec un nom, une aide et une erreur. Peut porter un texte ou une icône avant et après. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiLoad.vue` | Montre le chargement, l'erreur ou le vide d'une liste, puis son contenu. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiMoneyInput.vue` | Champ pour un montant en francs : les milliers s'espacent pendant la frappe, la valeur rendue est un nombre. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiNotice.vue` | Message dans la page : information, réussite, attente ou erreur. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiPhoneInput.vue` | Champ pour un numéro de téléphone du Bénin. Rend le numéro international, ou une valeur vide tant qu'il est incomplet. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiPhoto.vue` | Photo d'un plat ou d'une boutique : le téléphone choisit la plus petite taille utile. Sans photo, une place neutre. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiPhotoPicker.test.ts` | Choix de photo : le formulaire sait qu'un envoi est en cours, et une photo refusée ne reste pas. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiPhotoPicker.vue` | Choisit une photo, la montre tout de suite, l'envoie, puis dit si elle est acceptée. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiPill.vue` | Pastille d'état : un mot et une icône, jamais une couleur seule. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiSegmented.vue` | Choix entre deux ou trois vues voisines, comme « Samedi / Dimanche ». | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiSelect.vue` | Liste de choix qui s'ouvre en bas de l'écran, avec de grandes lignes faciles à toucher. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiSkeleton.vue` | Place réservée pendant le chargement, pour que la page ne saute pas. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiSteps.vue` | Avancement d'un parcours court : « Étape 2 sur 3 ». | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiTabBar.vue` | Onglets du bas de l'écran. La page ouverte est marquée par un trait, pas seulement par une couleur. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiTable.vue` | Tableau du back-office : une ligne par élément, montants à droite, défilement sur petit écran. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiTimeline.vue` | Suite des étapes d'une commande : faites, puis à venir. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiToaster.vue` | Affiche la notification du moment. À placer une seule fois, à la racine du site. | Ibra Le Jorgo | 29 Décembre 2026 |
| `UiWeekBand.vue` | La bande de la semaine, notre signature : sept jours, quand on commande et quand on reçoit. Se règle au doigt ou se lit seulement. | Ibra Le Jorgo | 29 Décembre 2026 |
| `components.test.ts` | Comportement des composants : un seul envoi, limites, erreurs annoncées, semaine. | Ibra Le Jorgo | 29 Décembre 2026 |
<!-- fin inventaire -->

## Historique
- 2026-12-29 : création.
