#!/usr/bin/env bash
# @ Author: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Create Time: Mardi 29 Décembre 2026 21:24
# @ Description: Met à jour les appels des écrans après un changement de l'API : description, puis génération.
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose -f docker/compose.local.yml exec -T api php artisan scramble:export --path=storage/framework/openapi.json > /dev/null
cp apps/api/storage/framework/openapi.json packages/contracts/openapi.json
npm run -s generate -w @repas/contracts
# Porte d'entrée : tous les groupes générés
{ cat packages/contracts/src/index.head.txt; echo "export * from './generated/api.schemas.ts'"; for f in packages/contracts/src/generated/*/*.ts; do echo "export * from './${f#packages/contracts/src/}'"; done; } > packages/contracts/src/index.ts
