/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:47
 * @ Description: Lecture faite par le serveur du site avant d'envoyer la page.
 */
import { ApiError, errorMessage } from '@repas/contracts'

/**
 * Attend une lecture, puis rend le vrai code de la page : une vente introuvable n'est pas une page réussie.
 * Sans cela, Google garderait nos messages d'erreur dans ses résultats.
 * @param query - la lecture de vue-query, son attente et son erreur
 */
export function readOnServer(query: { suspense: () => Promise<unknown>; error: Ref<unknown> }): void {
  onServerPrefetch(async () => {
    await query.suspense()
    const { error } = query
    if (!error.value) return
    // L'API ne répond pas : 503, « revenez plus tard »
    const isKnown = error.value instanceof ApiError && error.value.status >= 400
    throw createError({ statusCode: isKnown ? (error.value as ApiError).status : 503, message: errorMessage(error.value), fatal: true })
  })
}
