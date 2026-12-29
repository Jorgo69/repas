#!/usr/bin/env bash
# @ Author: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Create Time: Mardi 29 Décembre 2026 21:06
# @ Description: Lance tous les contrôles, un groupe à la fois pour ne pas faire chauffer le poste.
# @ Modified by: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Modified time: Mardi 29 Décembre 2026 22:25
set -euo pipefail
cd "$(dirname "$0")/.."
api="docker compose -f docker/compose.local.yml exec -T api"

# Deux groupes de front, pas plus : le poste a quatre cœurs
echo "── Style et types, des écrans et de l'API"
( node scripts/readmes.mjs --verifie && npm run -s lint && npm run -s types ) & ecrans=$!
( $api vendor/bin/pint --test && $api vendor/bin/phpstan analyse --no-progress --memory-limit=1G ) & serveur=$!
wait $ecrans && wait $serveur
# Les suites de tests passent l'une après l'autre
echo "── Tests de l'API"
$api vendor/bin/pest --parallel --processes=2 --coverage --min=80
echo "── Tests des écrans"
npm run -s test
echo "── Tests de l'analyse des photos"
docker run --rm -v "$PWD/services/analyse/src:/srv/src:ro" repas-analyse:dev npm test --silent
echo "Tout est bon."
