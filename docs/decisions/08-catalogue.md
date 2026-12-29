# 08. Le catalogue

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** tout laisser libre casse la recherche ; tout imposer empêche le vendeur de vendre ses spécialités.

**Décision :** la plateforme prépare, le vendeur adapte.
- **Back-office :** gère les catégories et des plats modèles avec leurs options habituelles.
- **Vendeur :** part d'un modèle ou crée son propre plat dans une catégorie existante, puis met sa photo, son prix et ses options.
- **Catégorie manquante :** le vendeur la propose, l'équipe accepte ou refuse.

**Options :** un plat a des groupes d'options (accompagnements, à retirer, portion…). Chaque groupe fixe ses choix, leur supplément de prix, et le nombre minimum et maximum de choix. Cela couvre les trois cas de la [décision 01](01-commander-et-pre-commander.md) :
- complet : aucun groupe ;
- ajustable : des groupes facultatifs ;
- à composer : des groupes obligatoires.

Règles :
- Un plat créé par un vendeur est vendable tout de suite ; le back-office peut en faire un modèle.
- Une option épuisée se désactive sans fermer la vente.
- Une commande payée garde ses prix, même si le vendeur les change ensuite.

**Raison :** des noms et des catégories communs rendent la recherche fiable.

**Option écartée :** catégories créées librement par les vendeurs.

**Impact :** les plats libres sont contrôlés automatiquement ([décision 21](21-controle-des-contenus.md)), pas relus à la main avant leur mise en vente ; il faut pouvoir les masquer depuis le back-office.
