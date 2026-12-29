/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Tests des composants et des écrans, dans un faux navigateur.
 */

import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [vue()],
  test: {
    environment: 'jsdom',
    include: ['packages/**/*.test.ts', 'apps/{web,admin}/**/*.test.ts'],
    exclude: ['**/node_modules/**', '**/.nuxt/**'],
    coverage: { include: ['packages/ui/src/**', 'apps/admin/src/**', 'apps/web/app/**'], exclude: ['**/*.test.ts'] },
  },
})
