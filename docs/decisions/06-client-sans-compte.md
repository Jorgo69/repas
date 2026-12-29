# 06. Le client sans compte et les messages

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** commander vite, sans mot de passe, tout en retrouvant sa commande et en la gardant privée.

**Décision :**
- Le client donne son nom, son numéro (obligatoire), son email (facultatif mais **encouragé**) et son adresse s'il est livré.
- Après le paiement, il arrive sur une page de suivi à lien secret, qui contient le code de remise.
- Lien perdu : il reçoit un code par email ou par SMS et retrouve ses commandes. Le numéro ou l'email seul ne suffit jamais.
- Le compte est facultatif, proposé après la commande ; les anciennes commandes y sont rattachées.
- Un plat est réservé 10 minutes pendant le paiement (délai réglable).

**Canaux :**

| Canal | Place |
|---|---|
| Email | premier choix, encouragé, car le moins cher |
| SMS | si le client n'a pas donné d'email |
| WhatsApp | plus tard, si le budget le permet |

Messages limités à l'essentiel : lien de suivi, départ en livraison, imprévus, code pour retrouver ses commandes.

**Raison :** le numéro sert au livreur et au paiement ; l'email évite de payer un SMS à chaque message.

**Option écartée :** compte obligatoire avant de commander.

**Impact :**
- Le système d'envoi doit accepter un nouveau canal sans tout refaire.
- La page de suivi s'affiche dès le paiement, même si aucun message n'arrive.
- Un avertissement à côté du code de remise rappelle de ne pas partager le lien.
