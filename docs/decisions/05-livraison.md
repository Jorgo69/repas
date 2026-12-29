# 05. La livraison

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** qui livre, le vendeur ou la plateforme ?

**Décision :** au début, le vendeur gère la livraison. Pour chaque vente, il propose un mode ou les deux :
- **Retrait sur place**, sans frais.
- **Livraison par le vendeur**, lui-même ou son livreur, selon la distance, à nos prix modèles ou aux siens ([décision 16](16-prix-de-livraison.md)).

Règles :
- Les frais de livraison sont payés avec la commande, à la plateforme, puis vont dans les gains du vendeur, qui paie son livreur.
- Le livreur n'a pas besoin de compte : le vendeur lui envoie un lien avec les adresses du jour, où il saisit le code du client. Détail : [parcours du livreur](../parcours/04-livreur.md).
- Un client trop loin le voit avant de payer et peut choisir le retrait s'il est proposé.

**Plus tard :** des livreurs de la plateforme, comme troisième mode, avec leur compte et leurs propres gains.

**Raison :** gérer des livreurs dès le départ serait un deuxième métier.

**Option écartée :** livreurs de la plateforme dès la première version.

**Impact :**
- Précise la [décision 03](03-circuit-de-l-argent.md) : la part versée directement au livreur ne concerne que les futurs livreurs de la plateforme.
- Le lien du livreur montre des adresses et des numéros de clients : il doit expirer et se limiter aux livraisons du jour.
