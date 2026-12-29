#!/usr/bin/env bash
# @ Author: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Create Time: Mardi 29 Décembre 2026 21:06
# @ Description: Lance tous les contrôles, un groupe à la fois pour ne pas faire chauffer le poste.
set -euo pipefail
cd "$(dirname "$0")/.."
api="docker compose -f docker/compose.local.yml exec -T api"

echo "── README et style"
node scripts/readmes.mjs --verifie
npm run -s lint
echo "── Types"
npm run -s types
echo "── API"
$api vendor/bin/pint --test
$api vendor/bin/phpstan analyse --no-progress --memory-limit=1G
$api vendor/bin/pest --coverage --min=80
echo "── Écrans"
npm run -s test
echo "Tout est bon."
