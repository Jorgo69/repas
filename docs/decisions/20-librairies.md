# 20. Les librairies

**Date :** 2026-12-29. **Statut :** actée par Jorgo.

**Problème :** ne pas réécrire ce qui existe, sans alourdir un site destiné à des téléphones moyens.

**Décision :** repartir d'une base déjà éprouvée. Versions vérifiées sur npm le 2026-12-29 ; elles seront figées au démarrage.

## Site et back-office

| Besoin | Librairie | Pourquoi |
|---|---|---|
| Site | Nuxt 4 | [décision 12](12-architecture.md) |
| Back-office | Vue 3, Vite, Vue Router | décision 12 |
| Styles | Tailwind CSS 4 | nos couleurs en variables, un seul endroit |
| Fenêtres, menus, listes | Reka UI | clavier et lecteurs d'écran déjà gérés, sans style imposé |
| Variantes de composants | class-variance-authority, tailwind-merge | variantes typées, sans classes en double |
| **Appels à l'API** | **Orval**, qui les génère depuis l'API | types et appels jamais écrits à la main ; un seul endroit met `X-Device-Id`, `X-Request-Id` et `Idempotency-Key` |
| Données, cache, nouveaux essais | TanStack Query (Vue) | gère chargement, erreur et réessai |
| Hors réseau | TanStack Query persist, idb-keyval | liste de cuisine et livraisons lisibles sans réseau |
| Page gardée sur le téléphone | @vite-pwa/nuxt | la page du livreur s'ouvre sans réseau |
| Contrôle des formulaires | Zod 4 | règles générées depuis l'API |
| Numéros de téléphone | libphonenumber-js | accepte toutes les écritures |
| Icônes | @lucide/vue | seules celles utilisées sont chargées |
| Erreurs en ligne | Sentry | déjà connu |

## Tests
Vitest, Vue Test Utils, Playwright, axe-core pour l'accessibilité.

## Sans librairie : le navigateur le fait déjà
| Besoin | Moyen |
|---|---|
| Position GPS | `navigator.geolocation` |
| Itinéraire | un lien vers Google Maps |
| Appeler, partager sur WhatsApp | liens `tel:` et partage du téléphone |
| Prix et dates en français | `Intl` |
| Les identifiants d'appel | `crypto.randomUUID()` |
| Alléger une photo | `canvas` ; browser-image-compression n'a plus de version depuis 2023 |

## À ne pas prendre

| Librairie | Raison |
|---|---|
| Nuxt UI | apporte son propre style, alors que nous avons le nôtre ; Reka UI, qui est dessous, suffit |
| @vee-validate/zod | ne prend pas en charge Zod 4 |
| lucide-vue-next | abandonnée au profit de @lucide/vue |
| Pinia | TanStack Query garde déjà les données ; à ajouter seulement si un vrai besoin apparaît |
| Une carte (MapLibre) sur le site | lourde ; la carte ne sert qu'au back-office, pour placer les repères connus |
| TypeScript 7 | trop récent ; rester en 6 |

## Images
libvips, Tesseract, zbar et un modèle libre de détection : voir la [décision 21](21-controle-des-contenus.md).

## API
Laravel 13, `jorgo69/laravel-cqrs-modules`, Scramble (décrit l'API pour Orval), Horizon, laravel-permission, laravel-phone, google2fa, intervention/image, Pest et Larastan.

**Raison :** les mêmes outils partout ; ce qui est appris ou corrigé dans un projet sert à l'autre.

**Impact :**
- Les composants partagés sont en Vue seul, pour servir aussi au back-office.
- Une nouvelle librairie demande une raison écrite ici.
