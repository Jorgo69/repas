/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:24
 * @ Description: Génère les appels à l'API depuis sa description. Tous passent par src/call.ts.
 */

import { defineConfig } from 'orval'

export default defineConfig({
  api: {
    input: './openapi.json',
    output: {
      target: './src/generated/api.ts',
      client: 'vue-query',
      httpClient: 'fetch',
      mode: 'tags-split',
      clean: true,
      override: {
        mutator: { path: './src/call.ts', name: 'call' },
        fetch: { includeHttpResponseReturnType: false },
      },
    },
  },
})
