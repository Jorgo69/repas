<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Page publique d'une vente : les plats, jusqu'à quand commander, quand recevoir.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 10:25
-->
<script setup lang="ts">
import { UiButton, UiNotice, money, showToast } from '@repas/ui'
import { ArrowRight, CalendarDays, Clock, Store } from '@lucide/vue'

// Large : la grille des plats et le panier tiennent côte à côte
definePageMeta({ wide: true })
const slug = String(useRoute().params.slug)
const { sale, query: { isPending, error, refetch, suspense }, items, count, total } = useCart(slug)
const composing = ref<CartDish | null>(null)
readOnServer({ suspense, error })
const { public: { apiUrl } } = useRuntimeConfig()
const names = computed(() => sale.value?.dishes.map((dish) => dish.name).join(', ') ?? 'Vente')
const STATES = { paused: 'Les commandes sont arrêtées pour le moment.', closed: 'Les commandes sont fermées.', cancelled: 'Cette vente est annulée.' }

/** Portions de ce plat déjà prises, toutes compositions confondues. */
function taken(id: string): number {
  return items.value.reduce((sum, item) => sum + (item.sale_dish_id === id ? item.quantity : 0), 0)
}

/** Ajoute au panier et ferme. */
function add(item: CartItem): void {
  items.value = addItem(items.value, item)
  composing.value = null
  showToast({ text: 'Ajouté au panier', actionLabel: 'Voir', action: () => { void navigateTo('/panier') } })
}

// Venu d'une carte de plat : ses choix s'ouvrent aussitôt, une seule fois
const route = useRoute()
onMounted(() => {
  const stop = watch(sale, (now) => {
    if (!now) return
    void nextTick(() => stop())
    const dish = now.state === 'open' ? now.dishes.find((one) => one.id === route.query.plat && one.left > 0) : null
    if (dish) composing.value = dish
    if (route.query.plat) void navigateTo({ query: { ...route.query, plat: undefined } }, { replace: true })
  }, { immediate: true })
})

// Aperçu du lien dans WhatsApp
useSeoMeta({
  title: () => (sale.value ? `${names.value}, ${sale.value.shop.name}` : 'Vente'),
  description: () => (sale.value ? `Commandez avant ${sayMoment(sale.value.closes_at)}. ${sale.value.slots.map(saySlot).join(' ; ')}.` : ''),
  ogImage: `${apiUrl}/v1/sales/${slug}/image/link`,
  ogType: 'website',
})
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div v-if="sale" class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_21rem]">
      <div class="grid gap-5">
        <header class="grid gap-2">
          <SaleShopLine :shop="sale.shop" />
          <p v-if="sale.state === 'open'" class="flex items-center gap-2 rounded-control bg-maize px-3.5 py-2.5 font-bold text-on-maize lg:w-fit"><Clock :size="20" class="shrink-0" aria-hidden="true" />Commandez avant {{ sayMoment(sale.closes_at) }}</p>
          <UiNotice v-else tone="wait">{{ STATES[sale.state] }}</UiNotice>
          <template v-if="sale.state !== 'open'"><SaleNextSale :next="sale.next_sale" /><SaleFollowShop :shop="sale.shop" /></template>
          <ul class="flex flex-wrap gap-x-6 gap-y-1">
            <li v-for="slot in sale.slots" :key="slot.id"><IconLine :icon="CalendarDays">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ saySlot(slot) }}</IconLine></li>
            <li v-if="sale.allows_delivery && sale.allows_pickup"><IconLine :icon="Store">Vous pouvez aussi venir chercher votre plat.</IconLine></li>
          </ul>
        </header>
        <ul class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
          <li v-for="(dish, i) in sale.dishes" :key="dish.id"><SaleDishTile :dish :is-open="sale.state === 'open'" :in-cart="taken(dish.id)" :eager="i < 3" @choose="composing = dish" /></li>
        </ul>
      </div>
      <CartSide v-if="sale.state === 'open'" :slug />
      <OrderComposeDish :dish="composing" @close="composing = null" @add="add" />
      <div v-if="count && sale.state === 'open'" class="sticky bottom-[calc(3.875rem+env(safe-area-inset-bottom))] z-10 -mx-4 border-t border-line bg-page px-4 py-3 lg:hidden"><UiButton :href="`/vente/${slug}/commander`" block>Commander, {{ money(total) }}<ArrowRight :size="20" aria-hidden="true" /></UiButton></div>
    </div>
  </QueryState>
</template>
