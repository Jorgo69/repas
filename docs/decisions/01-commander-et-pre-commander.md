# 01. Commander et pré-commander

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** « pré-commander » mélangeait le moment où le client est servi et la façon dont le plat est composé.

**Décision :** le vendeur fait deux réglages indépendants pour chaque plat.
- **Quand :** maintenant, ou à une date qu'il a prévue.
- **Comment :** complet, ajustable (ajouter ou retirer), ou à composer.

Le client voit « Commander » si c'est pour maintenant, « Pré-commander pour (jour) » si c'est pour plus tard. Dans les deux cas, il ne modifie que ce que le vendeur autorise.

**Raison :** un plat complet peut être livré samedi, et un plat à composer peut être servi tout de suite.

**Option écartée :** pré-commande = toujours un plat à composer. Elle bloque ces deux cas.

**Impact :** remplace la distinction commander / pré-commander décrite dans `docs/vision.md`.
