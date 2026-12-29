# 03. Le circuit de l'argent

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** qui reçoit l'argent du client, le vendeur ou la plateforme ?

**Décision :** l'argent passe par la plateforme dès la première version. Le client paie via un agrégateur (FedaPay par exemple). L'argent arrive sur notre compte marchand **chez l'agrégateur**, qui le détient tant que nous n'avons pas demandé de retrait. La plateforme envoie ensuite à chacun sa part : le vendeur, et le livreur s'il y en a un.

**Sans exception :** aucun paiement direct au vendeur, y compris en espèces à la livraison.

**Ce que cela permet :** confirmation automatique du paiement, remboursement par la plateforme, commission prélevée à la source.

**Option écartée :** paiement direct au vendeur (envisagé pour démarrer plus léger) ; la plateforme n'aurait pas pu garantir un remboursement.

**Impact :**
- La plateforme doit gérer les reversements, les remboursements, les litiges et les frais du prestataire de paiement.
- **À confirmer avec l'agrégateur avant le lancement :** ses conditions pour une plateforme qui paie ensuite des vendeurs.
- Le moment du paiement et celui du reversement sont fixés par la [décision 04](04-gains-et-retraits.md).
