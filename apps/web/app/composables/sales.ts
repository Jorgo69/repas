/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:38
 * @ Description: Ventes et semaines types de la vendeuse, relues ensemble : l'une change l'autre.
 */

import { getMyShopSalesIndexQueryKey, getMyShopWeeklyPlansIndexQueryKey, useMyShopSalesIndex, useMyShopWeeklyPlansIndex } from '@repas/contracts'

/** Listes de la vendeuse et leur relecture. */
export function useSales() {
  const { $queryClient } = useNuxtApp()
  return {
    sales: useMyShopSalesIndex({ query: { refetchInterval: 60_000 } }),
    plans: useMyShopWeeklyPlansIndex(),
    reload: () => Promise.all([getMyShopSalesIndexQueryKey(), getMyShopWeeklyPlansIndexQueryKey()].map((queryKey) => $queryClient.invalidateQueries({ queryKey }))),
  }
}

/** « 1 commandé », « 12 commandés ». */
export function counted(quantity: number): string {
  return `${quantity} commandé${quantity > 1 ? 's' : ''}`
}

/** Mots d'une vente pour la vendeuse. */
export const SALE_STATES = {
  draft: { label: 'Dates à revoir', tone: 'error' }, ready: { label: 'Prête', tone: 'neutral' }, open: { label: 'Ouverte', tone: 'ok' }, paused: { label: 'En pause', tone: 'wait' },
  closed: { label: 'À livrer', tone: 'action' }, done: { label: 'Terminée', tone: 'neutral' }, cancelled: { label: 'Annulée', tone: 'error' },
} as const
