<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Page fixe d'une boutique, avec ses ventes ouvertes.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 10:25
-->
<script setup lang="ts">
import { useShopsShow } from '@repas/contracts'
import { UiNotice, UiPhoto } from '@repas/ui'
import { CalendarDays, Clock, MapPin, Star, Store } from '@lucide/vue'

definePageMeta({ wide: true })
const slug = String(useRoute().params.slug)
const { data: shop, isPending, error, refetch, suspense } = useShopsShow(slug)
// Sans photo de boutique, un de ses plats la représente, comme à l'accueil
const face = computed(() => shop.value?.photo ?? shop.value?.sales.flatMap((sale) => sale.dishes).find((dish) => dish.photo)?.photo ?? null)
const { baskets } = useBaskets()
/** Portions de ce plat déjà au panier. */
const taken = (sale: string, id: string): number => (baskets.value[sale] ?? []).reduce((sum, item) => sum + (item.sale_dish_id === id ? item.quantity : 0), 0)
readOnServer({ suspense, error })
useSeoMeta({ title: () => shop.value?.name ?? 'Boutique', description: () => (shop.value ? `Les plats de ${shop.value.name}, à ${shop.value.city}.` : ''), ogImage: () => shop.value?.photo?.medium ?? undefined })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <header class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-card bg-block p-4 lg:p-6">
        <span class="grid size-18 shrink-0 place-items-center overflow-hidden rounded-card bg-page text-link lg:size-26"><UiPhoto v-if="face" :photo="face" alt="" sizes="104px" eager /><Store v-else :size="34" aria-hidden="true" /></span>
        <div class="grid min-w-0 grow basis-40 gap-1"><h1 class="text-title font-bold">{{ shop.name }}</h1><IconLine :icon="MapPin">{{ shop.city }}</IconLine><a v-if="shop.rating" href="#avis" class="flex min-h-12 w-fit items-center text-ink"><SaleShopRating :rating="shop.rating" /></a></div>
        <div class="w-full rounded-control bg-page sm:w-auto"><SaleFollowShop :shop /></div>
      </header>
      <template v-if="!shop.sales.length"><UiNotice>Pas de vente en ce moment.</UiNotice><SaleNextSale :next="shop.next_sale" /></template>
      <section v-for="sale in shop.sales" :key="sale.slug" class="grid gap-3">
        <IconTitle :icon="Clock">Commandez avant {{ sayMoment(sale.closes_at) }}</IconTitle>
        <ul class="flex flex-wrap gap-x-6 gap-y-1"><li v-for="slot in sale.slots" :key="slot.id"><IconLine :icon="CalendarDays" class="text-soft">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ saySlot(slot) }}</IconLine></li></ul>
        <ul class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4"><li v-for="(dish, i) in sale.dishes" :key="dish.id"><SaleDishTile :dish is-open :in-cart="taken(sale.slug, dish.id)" :href="dishLink(sale.slug, dish.id)" :eager="i < 4" /></li></ul>
      </section>
      <section v-if="shop.reviews.length" id="avis" class="grid scroll-mt-24 gap-3">
        <IconTitle :icon="Star">Avis</IconTitle>
        <ul class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3"><li v-for="review in shop.reviews" :key="review.id"><SaleReviewCard :review /></li></ul>
      </section>
      <ReportDialog :id="shop.id" type="shop" :name="shop.name" />
    </template>
  </QueryState>
</template>
