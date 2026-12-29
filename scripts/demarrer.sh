#!/usr/bin/env bash
# @ Author: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Create Time: Mardi 29 Décembre 2026 21:06
# @ Description: Démarre tout en local : Docker (API, base, Redis, faux email), migrations, puis les deux sites.
set -euo pipefail
cd "$(dirname "$0")/.."
compose="docker compose -f docker/compose.local.yml"

# Premier lancement : réglages locaux et paquets
[ -f apps/api/.env ] || cp apps/api/.env.example apps/api/.env
[ -d node_modules ] || npm ci
$compose up -d --wait api
[ -d apps/api/vendor ] || $compose exec -T api composer install
grep -q '^APP_KEY=.' apps/api/.env || $compose exec -T api php artisan key:generate
$compose exec -T api php artisan migrate --force
$compose up -d

echo "Site : http://localhost:3000 — Back-office : http://localhost:3001 — API : http://localhost:57080 — Emails : http://localhost:57025"
# Les deux sites s'arrêtent ensemble avec Ctrl+C
trap 'kill 0' EXIT
npm run dev -w @repas/web & npm run dev -w @repas/admin & wait
