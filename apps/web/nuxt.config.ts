/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Site public, espace client, espace vendeuse et espace livreur. Les pages publiques sont rendues sur le serveur, pour Google et les aperçus WhatsApp.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 08:43
 */

import tailwindcss from '@tailwindcss/vite'
import { themeScript } from '../../packages/ui/src/theme.ts'

export default defineNuxtConfig({
  compatibilityDate: '2026-12-01',
  devtools: { enabled: false },
  telemetry: false,
  // Chaque lecture faite par le serveur sait pour quel visiteur elle est faite
  experimental: { asyncContext: true },
  css: ['~/assets/main.css'],
  vite: { plugins: [tailwindcss()] },
  app: { head: { htmlAttrs: { lang: 'fr' }, viewport: 'width=device-width, initial-scale=1, viewport-fit=cover', script: [{ innerHTML: themeScript, tagPosition: 'head' }] } },
  build: { transpile: ['@repas/ui', '@repas/contracts'] },
  // Espaces privés : construits dans le téléphone, avec sa session
  routeRules: Object.fromEntries(['/connexion', '/compte', '/mes-commandes', '/panier', '/ma-boutique/**', '/vente/*/commander', '/suivi/**', '/livraisons/**', '/paiement-simule/**'].map((path) => [path, { ssr: false }])),
  // Scripts et styles compressés une fois pour toutes, à la construction
  nitro: { compressPublicAssets: { gzip: true, brotli: true } },
  runtimeConfig: {
    // Adresse de l'API vue depuis le serveur (NUXT_API_URL), puis depuis le navigateur (NUXT_PUBLIC_API_URL)
    apiUrl: 'http://localhost:57080',
    public: { apiUrl: 'http://localhost:57080', appName: 'Wadu' },
  },
})
