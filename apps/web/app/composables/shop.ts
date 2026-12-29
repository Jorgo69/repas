/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Boutique de la personne connectée, et de quoi la relire après un changement.
 */

import { ApiError, getMyShopShowQueryKey, useMyShopShow, type MyShopShow200 } from '@repas/contracts'

/** Demande la boutique. Sans boutique, mène à son ouverture. */
export function useShop() {
  const { $queryClient } = useNuxtApp()
  const query = useMyShopShow()
  watch(query.error, (error) => { if (error instanceof ApiError && error.status === 404) void navigateTo('/ma-boutique/ouvrir', { replace: true }) }, { immediate: true })
  return { ...query, reload: () => $queryClient.invalidateQueries({ queryKey: getMyShopShowQueryKey() }) }
}

/** Il manque encore quelque chose pour que l'équipe vérifie le compte. */
export function needsPapers(shop: MyShopShow200): boolean {
  return shop.status === 'to_fix' || (shop.status === 'incomplete' && !(shop.has_identity && shop.payout_accounts.length > 0))
}
