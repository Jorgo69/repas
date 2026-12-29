/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Démarrage du back-office : adresse de l'API, données et navigation.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

import { ApiError, configureApi } from '@repas/contracts'
import { currentTheme, setTheme } from '@repas/ui'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { createApp } from 'vue'
import App from './App.vue'
import { router } from './router'
import './main.css'

configureApi({ baseUrl: import.meta.env.VITE_API_URL ?? 'http://localhost:57080' })
setTheme(currentTheme())

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 15_000,
      // Un refus de l'API ne change pas en réessayant ; une panne, peut-être
      retry: (count, error) => count < 2 && !(error instanceof ApiError && error.status > 0 && error.status < 500),
    },
  },
})
createApp(App).use(router).use(VueQueryPlugin, { queryClient }).mount('#app')
