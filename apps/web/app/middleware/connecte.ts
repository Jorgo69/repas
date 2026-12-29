/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Demande de se connecter, puis ramène à la page voulue.
 */

import { ApiError, getMeShowQueryOptions } from '@repas/contracts'

export default defineNuxtRouteMiddleware(async (to) => {
  try {
    await useNuxtApp().$queryClient.ensureQueryData(getMeShowQueryOptions() as never)
  } catch (error) {
    // Une coupure de réseau ne déconnecte personne : la page montrera l'erreur
    if (error instanceof ApiError && error.status === 401) return navigateTo({ path: '/connexion', query: { retour: to.fullPath } })
  }
})
