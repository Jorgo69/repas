# 04. Les gains et les demandes de retrait

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** FedaPay ne reverse pas automatiquement aux vendeurs : l'argent reste chez lui jusqu'à ce que la plateforme demande un retrait. Il faut donc une façon simple de payer chacun.

**Décision :** des gains visibles, des retraits à la demande.
- L'argent des clients reste **chez l'agrégateur**, pas chez nous. Personne ne reçoit d'avance, vendeur nouveau ou ancien.
- Chacun voit sur son tableau de bord ce qui est à lui.
- Il demande un retrait quand il veut, sur ce qui est disponible.
- **Remboursements : même règle.** Le client signale chez nous, l'équipe examine et envoie l'argent à la main. Rien d'automatique, et l'agrégateur n'intervient jamais, même s'il le propose.
- **Tous les retraits sont manuels, aucun n'est automatisé.** Seule notre équipe a accès au compte chez l'agrégateur ; les utilisateurs n'y ont jamais affaire et ne traitent qu'avec nous.
- L'équipe envoie l'argent, puis enregistre l'envoi avec sa preuve. Deux façons : avec nos propres fonds, ou après une demande de retrait chez l'agrégateur.

**Ce que chacun voit :**

| État | Sens |
|---|---|
| En attente | le client a payé, la commande n'est pas encore livrée |
| Disponible | la livraison est confirmée, retirable à tout moment |
| Demandé | demande de retrait en cours de traitement |
| Versé | virement fait, preuve consultable |

**Règles de la commande :**
- Le client paie la totalité à la commande.
- À la remise, il donne le code affiché sur sa page de suivi : la part devient disponible.
- Sans code, le vendeur marque « livré » et la part devient disponible après 24 h si le client ne signale rien.
- Client absent : le vendeur est payé quand même.
- Vendeur qui ne livre pas : le client est remboursé en totalité.

**Raison :** la plateforme ne perd jamais une avance, et le remboursement est toujours possible tant que la commande n'est pas livrée.

**Option écartée :** avance de 50 % à la fermeture de la vente.

**Impact :**
- Le vendeur finance ses ingrédients lui-même.
- Si l'équipe paie avec ses propres fonds, il faut suivre ce qui reste à récupérer chez l'agrégateur.
- Le délai de 24 h est réglable dans le back-office.
- **Ce n'est pas un portefeuille rechargeable :** un solde que l'on recharge serait de la monnaie électronique, soumise à agrément. On affiche des gains, on ne permet ni dépôt ni paiement avec ce solde.
