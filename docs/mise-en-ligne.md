# Mise en ligne

À faire une fois, dans l'ordre. Tout a été essayé en local avec `docker/compose.production.yml` ; rien n'est encore en ligne.

## 1. Ce qu'il faut
- [ ] Un serveur avec Dokploy : 4 Go de mémoire au moins, 40 Go de disque
- [ ] Un domaine, avec trois adresses : le site (`wadu…`), le back-office (`admin…`), l'API (`api…`)
- [ ] Un compte FedaPay validé, en mode réel
- [ ] Un fournisseur d'emails (SMTP) et ses réglages DNS : SPF, DKIM, DMARC
- [ ] Trois espaces Cloudflare R2 : photos publiques, fichiers fermés, sauvegardes
- [ ] **Un fournisseur de SMS.** Aucun n'est branché : sans lui, un SMS échoue et l'alerte s'affiche. Ceux qui donnent un email reçoivent tout par email. Le branchement est un seul fichier, à la place de `LocalSmsSender`.

## 2. Réglages
À saisir dans Dokploy, jamais dans le dépôt.

| Réglage | Valeur |
|---|---|
| `APP_URL`, `WEB_URL`, `ADMIN_URL` | les trois adresses, avec `https://`, sans `/` à la fin |
| `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` |
| `DB_PASSWORD` | `openssl rand -hex 24` |
| `BACKUP_KEY` | `openssl rand -hex 32` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | fournisseur d'emails ; `MAIL_MAILER=smtp` |
| `FEDAPAY_MODE` | `live` |
| `FEDAPAY_SECRET_KEY`, `FEDAPAY_PUBLIC_KEY`, `FEDAPAY_WEBHOOK_SECRET` | compte FedaPay |
| `FEDAPAY_FEES_ON_TOP` | `true` si FedaPay ajoute ses frais au client |
| `FILES_DRIVER`, `BACKUP_DRIVER` | `s3` |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_ENDPOINT` | clé R2 |
| `AWS_BUCKET_PUBLIC`, `AWS_BUCKET_PRIVATE`, `AWS_BUCKET_BACKUPS` | les trois espaces |
| `AWS_URL` | adresse publique de l'espace des photos |

**Gardez `APP_KEY` et `BACKUP_KEY` aussi hors du serveur.** Sans `BACKUP_KEY`, aucune sauvegarde ne se relit. Sans `APP_KEY`, les numéros et les pièces restent illisibles, même après une restauration.

## 3. Lancer
1. Dans Dokploy, créer un projet « Compose » sur la branche `main`, fichier `docker/compose.production.yml`.
2. Relier les adresses : site → `web` port 3000, back-office → `admin` port 8080, API → `api` port 8080. Activer HTTPS.
3. Déployer. La base se crée seule.
4. Dans le terminal du service `api` :

```bash
php artisan db:seed --class=StartSeeder --force
```

```bash
php artisan team:create-admin adresse@exemple.com "Nom"
```

La première commande ajoute les villes, les repères, les prix de livraison et les plats modèles. Les comptes d'essai ne peuvent pas être créés en ligne.

## 4. FedaPay
- Webhook : `https://<api>/v1/webhooks/fedapay`, événements de transaction.
- **Décocher « désactiver le webhook en cas d'erreurs »** : sinon une coupure de quelques minutes l'éteint pour toujours.
- Sans webhook, rien n'est perdu : chaque paiement en attente est relu toutes les minutes.
- Faire un vrai paiement de petit montant, puis comparer la caisse du back-office au solde FedaPay.

## 5. Vérifier avant d'ouvrir
- [ ] `https://<api>/v1/health` répond `ok`
- [ ] Back-office, « État technique » : tout est « Bon ». « Essai de restauration » dit « Jamais réussi » jusqu'à la commande ci-dessous

```bash
php artisan sauvegarde:faire --essai
```

- [ ] Un service de surveillance extérieur appelle `https://<api>/v1/health/system` : il prévient même si tout le serveur tombe
- [ ] Un email reçu, hors des indésirables
- [ ] Une photo envoyée s'affiche
- [ ] Les réglages du back-office relus un par un : commission, frais, délais

## 6. Sauvegardes
Toutes les 15 minutes, chiffrées. Tout est gardé 2 jours, puis une copie par jour pendant 30 jours. Le 1er du mois, la dernière est restaurée dans une base provisoire et contrôlée.

Pour revenir en arrière, sans jamais écraser la base actuelle :

```bash
php artisan sauvegarde:restaurer repas_retour
```

Mettre ensuite `DB_DATABASE=repas_retour` dans Dokploy et redéployer. `--copie=base/AAAA-MM-JJ-HHMM.dump.enc` choisit une copie précise. Les photos vivent dans R2, elles ne sont pas dans ces copies.

## 7. Changer de version
`dev` → `staging` → `main`, chaque fois par une PR. Dokploy redéploie `main`. Avant un gros changement : `php artisan sauvegarde:faire`.

## Mesures
| Quoi | Résultat |
|---|---|
| 100 commandes ensemble pour 20 portions | 20 vendues, 80 refusées, stock juste, 2,7 s au pire |
| 10 retraits ensemble sur le même solde | 1 accepté |
| Page d'accueil, petit téléphone, 4G lente | contenu en 0,6 s, 171 Ko |
| Sauvegarde puis restauration de la base d'essai | 4 s |

Mesuré sur un poste de 4 cœurs, qui portait aussi le client de mesure. À refaire sur le vrai serveur.
