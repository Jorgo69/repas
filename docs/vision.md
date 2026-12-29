# Vision

Besoin exprimé par Jorgo le 2026-12-29. 

## Origine
Beaucoup de contacts WhatsApp publient des statuts pour vendre des mets : ils prennent les commandes en semaine, par exemple, et livrent le week-end.

## Rôle
Un site ou une application web qui met en contact les clients et les vendeurs de mets.

## Acteurs
- **Client** : commande et suit jusqu'à la livraison, même sans être connecté.
- **Vendeur ou cuisinier** : publie ses mets par catégorie, fixe ses règles de commande et de livraison.
- **Équipe de la plateforme (back-office)** : fournit et gère les catégories par défaut, facilite les ajouts.
- **Livreur** : rôle prévu, rattaché au vendeur au début ([décision 05](decisions/05-livraison.md)).

## Ce que le client peut faire
Formulation d'origine, précisée par la [décision 01](decisions/01-commander-et-pre-commander.md).
- **Commander** : le plat existe déjà au complet ; le client ajoute ou retire seulement ce que le vendeur autorise.
- **Pré-commander** : le client compose davantage, par exemple un Atassi avec friture, poisson, soja.

## Principe central : le vendeur configure, le client suit
- Le vendeur décide quand il prend les commandes et quand il livre : semaine puis week-end, ou commande le lundi et livraison le mardi ou le mercredi, etc.
- La plateforme n'impose aucun rythme.
- Le client ne peut pas exiger une livraison hors des jours prévus par le vendeur.
