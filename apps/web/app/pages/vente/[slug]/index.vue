<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Page publique d'une vente : les plats, jusqu'à quand commander, quand recevoir.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { UiButton, UiCard, UiNotice, UiPhoto, UiPill, money, showToast } from '@repas/ui'
import { ArrowRight, CalendarDays, Clock, Store } from '@lucide/vue'

const slug = String(useRoute().params.slug)
const { sale, query: { isPending, error, refetch, suspense }, items, count, total } = useCart(slug)
const composing = ref<CartDish | null>(null)
readOnServer({ suspense, error })
const { public: { apiUrl } } = useRuntimeConfig()
const names = computed(() => sale.value?.dishes.map((dish) => dish.name).join(', ') ?? 'Vente')
const STATES = { paused: 'Les commandes sont arrêtées pour le moment.', closed: 'Les commandes sont fermées.', cancelled: 'Cette vente est annulée.' }

/** Ajoute au panier et ferme. */
function add(item: CartItem): void {
  items.value = addItem(items.value, item)
  composing.value = null
  showToast({ text: 'Ajouté au panier', actionLabel: 'Voir', action: () => { void navigateTo('/panier') } })
}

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
    <template v-if="sale">
      <header class="grid gap-2">
        <h1 class="text-title font-bold">{{ names }}</h1>
        <SaleShopLine :shop="sale.shop" />
        <p v-if="sale.state === 'open'" class="flex items-center gap-2 rounded-control bg-maize px-3.5 py-2.5 font-bold text-on-maize"><Clock :size="20" class="shrink-0" aria-hidden="true" />Commandez avant {{ sayMoment(sale.closes_at) }}</p>
        <UiNotice v-else tone="wait">{{ STATES[sale.state] }}</UiNotice>
        <template v-if="sale.state !== 'open'"><SaleNextSale :next="sale.next_sale" /><SaleFollowShop :shop="sale.shop" /></template>
        <ul class="grid gap-1"><li v-for="slot in sale.slots" :key="slot.id"><IconLine :icon="CalendarDays">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ saySlot(slot) }}</IconLine></li></ul>
        <IconLine v-if="sale.allows_delivery && sale.allows_pickup" :icon="Store">Vous pouvez aussi venir chercher votre plat.</IconLine>
      </header>
      <ul class="grid gap-4">
        <li v-for="(dish, i) in sale.dishes" :key="dish.id">
          <UiCard flush class="grid">
            <div class="aspect-4/3"><UiPhoto :photo="dish.photo" :alt="dish.name" sizes="(min-width: 600px) 568px, 100vw" :eager="i === 0" /></div>
            <div class="grid gap-1.5 p-3.5">
              <div class="flex items-start justify-between gap-3"><h2 class="text-sub font-bold">{{ dish.name }}</h2><b class="text-sub tabular-nums">{{ money(dish.price) }}</b></div>
              <p v-if="dish.description" class="text-soft">{{ dish.description }}</p>
              <template v-if="dish.left === 0"><UiPill class="w-fit">Épuisé</UiPill><SaleWaitDish v-if="sale.state === 'open'" :dish /></template>
              <p v-else-if="dish.left <= 10" class="font-semibold">Il en reste {{ dish.left }}</p>
              <UiButton v-if="sale.state === 'open' && dish.left > 0" :label="`Choisir ${dish.name}`" variant="secondary" @click="composing = dish">Choisir</UiButton>
            </div>
          </UiCard>
        </li>
      </ul>
      <OrderComposeDish :dish="composing" @close="composing = null" @add="add" />
      <div v-if="count && sale.state === 'open'" class="sticky bottom-[calc(3.875rem+env(safe-area-inset-bottom))] z-10 -mx-4 border-t border-line bg-page px-4 py-3 lg:bottom-0"><UiButton :href="`/vente/${slug}/commander`" block>Commander, {{ money(total) }}<ArrowRight :size="20" aria-hidden="true" /></UiButton></div>
    </template>
  </QueryState>
</template>
