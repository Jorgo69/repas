/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Panier d'une vente, gardé dans le téléphone jusqu'au paiement.
 */

import { useSalesShow } from '@repas/contracts'

/** Contenu du panier relu avec la vente du moment : un plat ou un choix disparu s'enlève tout seul. */
export function useCart(slug: string) {
  const { data: sale, ...query } = useSalesShow(slug, { query: { refetchInterval: 30_000 } })
  const items = ref<CartItem[]>([])
  const name = `panier:${slug}`

  onMounted(() => {
    try {
      items.value = JSON.parse(localStorage.getItem(name) ?? '[]') as CartItem[]
    } catch {
      // Panier illisible : on repart de zéro
    }
    watch(items, (value) => localStorage.setItem(name, JSON.stringify(value)), { deep: true })
  })

  const lines = computed(() => items.value.flatMap((item, index) => {
    const dish = sale.value?.dishes.find((one) => one.id === item.sale_dish_id)
    return dish ? [{ index, item, dish, unit: unitPrice(dish, item.option_ids), options: chosenOptions(dish, item.option_ids) }] : []
  }))

  return {
    sale, query, items, lines,
    count: computed(() => lines.value.reduce((sum, line) => sum + line.item.quantity, 0)),
    total: computed(() => lines.value.reduce((sum, line) => sum + line.unit * line.item.quantity, 0)),
    clear: () => { items.value = []; localStorage.removeItem(name) },
  }
}
