/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:12
 * @ Description: Parcours dans un vrai navigateur, à 360 px puis sur ordinateur. Deux pages à la fois au plus.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

import { defineConfig, devices } from '@playwright/test'

export default defineConfig({
  testDir: './tests',
  workers: 2,
  timeout: 30_000,
  // La page de suivi relit un paiement toutes les 5 secondes : attendre au moins deux lectures
  expect: { timeout: 12_000 },
  reporter: 'line',
  use: { actionTimeout: 10_000, baseURL: process.env.WEB_URL ?? 'http://localhost:3000', trace: 'retain-on-failure' },
  projects: [
    { name: 'telephone', use: { ...devices['Pixel 7'], viewport: { width: 360, height: 740 } } },
    { name: 'ordinateur', use: { ...devices['Desktop Chrome'] } },
  ],
})
