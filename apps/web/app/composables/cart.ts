/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Le panier : les plats de toutes les vendeuses, gardés dans le téléphone jusqu'au paiement.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 08:43
 */

import { ApiError, useSalesShow } from '@repas/contracts'
import { showToast } from '@repas/ui'

const PREFIX = 'panier:'
/** La lecture et la sauvegarde ne démarrent qu'une fois, même si l'en-tête et la page s'en servent */
let started = false

/** Relit tous les paniers du téléphone, un par vente. Un panier illisible est ignoré. */
function readKept(): Baskets {
  const kept: Baskets = {}
  try {
    for (const key of Object.keys(localStorage).filter((one) => one.startsWith(PREFIX))) {
      const items = parseBasket(localStorage.getItem(key))
      if (items.length) kept[key.slice(PREFIX.length)] = items
    }
  } catch {
    // Mémoire interdite : le panier vit le temps de la visite
  }
  return kept
}

/** Écrit chaque panier et efface ceux qui sont vides. */
function keep(baskets: Baskets): void {
  try {
    for (const key of Object.keys(localStorage)) if (key.startsWith(PREFIX) && !baskets[key.slice(PREFIX.length)]?.length) localStorage.removeItem(key)
    for (const [slug, items] of Object.entries(baskets)) if (items.length) localStorage.setItem(PREFIX + slug, JSON.stringify(items))
  } catch {
    // Mémoire pleine : le panier reste à l'écran, sans sauvegarde
  }
}

/** Tous les paniers en cours, et leur nombre de plats pour l'en-tête. */
export function useBaskets() {
  const baskets = useState<Baskets>('paniers', () => ({}))
  const ready = useState('paniers-lus', () => false)

  // Après le premier affichage : le serveur ne connaît pas le panier, les deux pages doivent être pareilles
  onMounted(() => {
    if (started) return
    started = true
    baskets.value = readKept()
    ready.value = true
    effectScope(true).run(() => watch(baskets, keep, { deep: true }))
    // Un plat ajouté dans un autre onglet se voit ici aussi
    window.addEventListener('storage', (event) => { if (event.key?.startsWith(PREFIX)) baskets.value = readKept() })
  })

  return { baskets, ready, count: computed(() => countDishes(baskets.value)) }
}

/** Panier d'une vente, relu avec la vente du moment : un plat disparu s'enlève tout seul, une vente finie aussi. */
export function useCart(slug: string) {
  const { data: sale, ...query } = useSalesShow(slug, { query: { refetchInterval: 30_000 } })
  const { baskets, ready } = useBaskets()
  const items = computed<CartItem[]>({
    get: () => baskets.value[slug] ?? [],
    set: (value) => { baskets.value = { ...baskets.value, [slug]: value } },
  })
  const clear = (): void => { items.value = [] }

  watch([sale, ready, query.error], ([now, isReady, error]) => {
    if (!isReady || !items.value.length) return
    if (error instanceof ApiError && error.status === 404) return clear()
    if (!now) return
    if (now.state === 'closed' || now.state === 'cancelled') {
      clear()
      showToast({ text: `La vente de ${now.shop.name} est finie. Ses plats quittent votre panier.` })
      return
    }
    const known = items.value.filter((item) => now.dishes.some((dish) => dish.id === item.sale_dish_id))
    if (known.length < items.value.length) items.value = known
  }, { immediate: true })

  const lines = computed(() => items.value.flatMap((item, index) => {
    const dish = sale.value?.dishes.find((one) => one.id === item.sale_dish_id)
    return dish ? [{ index, item, dish, unit: unitPrice(dish, item.option_ids), options: chosenOptions(dish, item.option_ids) }] : []
  }))

  /** Change une quantité ; à zéro, le plat s'en va, avec de quoi se raviser. */
  function setQuantity(index: number, quantity: number): void {
    if (quantity > 0) {
      items.value = items.value.map((one, i) => (i === index ? { ...one, quantity } : one))
      return
    }
    const before = items.value
    items.value = before.filter((_, i) => i !== index)
    showToast({ text: 'Plat enlevé', actionLabel: 'Annuler', action: () => { items.value = before } })
  }

  return {
    sale, query, items, lines, setQuantity, clear,
    count: computed(() => lines.value.reduce((sum, line) => sum + line.item.quantity, 0)),
    total: computed(() => lines.value.reduce((sum, line) => sum + line.unit * line.item.quantity, 0)),
  }
}
