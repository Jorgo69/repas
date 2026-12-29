/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Prépare les appels à l'API et la mémoire des données, sur le serveur comme dans le navigateur.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

import { ApiError, configureApi, uuid } from '@repas/contracts'
import { QueryClient, VueQueryPlugin, dehydrate, hydrate, type DehydratedState } from '@tanstack/vue-query'

// Le serveur du site a son propre identifiant d'appareil (décision 19)
const serverDevice = import.meta.server ? uuid() : undefined

export default defineNuxtPlugin((nuxt) => {
  const config = useRuntimeConfig()
  configureApi(import.meta.server ? { baseUrl: config.apiUrl, deviceId: serverDevice } : { baseUrl: config.public.apiUrl })

  const state = useState<DehydratedState | null>('requetes', () => null)
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 15_000,
        // Un refus de l'API ne change pas en réessayant ; une panne, peut-être
        retry: (count, error) => import.meta.client && count < 2 && !(error instanceof ApiError && error.status > 0 && error.status < 500),
      },
    },
  })
  nuxt.vueApp.use(VueQueryPlugin, { queryClient })

  // Ce que le serveur a lu n'est pas redemandé par le téléphone
  if (import.meta.server) nuxt.hooks.hook('app:rendered', () => { state.value = dehydrate(queryClient) })
  else if (state.value) hydrate(queryClient, state.value)

  return { provide: { queryClient } }
})
