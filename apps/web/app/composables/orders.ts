/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:22
 * @ Description: Commandes payées d'une vente, gardées dans le téléphone de la vendeuse.
 */

import { getMyShopSalesOrdersQueryKey, useMyShopSalesOrders, type MyShopSalesOrders200 } from '@repas/contracts'

export type ShopOrder = MyShopSalesOrders200['orders'][number]

/** Lit les commandes ; sans réseau, montre la dernière lecture. */
export function useSaleOrders(saleId: string) {
  const { $queryClient } = useNuxtApp()
  const name = `commandes:${saleId}`
  const query = useMyShopSalesOrders(saleId, { query: { initialData: readKept<MyShopSalesOrders200>(name), initialDataUpdatedAt: 0, refetchInterval: 30_000 } })
  watch(query.data, (value) => keep(name, value))
  return { query, reload: () => $queryClient.invalidateQueries({ queryKey: getMyShopSalesOrdersQueryKey(saleId) }) }
}

/** Le plat reste à remettre. */
export function isRunning(order: { status: string }): boolean {
  return ['paid', 'preparing', 'on_the_way', 'ready_for_pickup'].includes(order.status)
}
