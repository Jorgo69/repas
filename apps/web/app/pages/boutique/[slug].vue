<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Page fixe d'une boutique, avec ses ventes ouvertes.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { useShopsShow } from '@repas/contracts'
import { UiCard, UiDishRow, UiNotice, UiPhoto } from '@repas/ui'
import { CalendarDays, Clock, MapPin, Star } from '@lucide/vue'

const slug = String(useRoute().params.slug)
const { data: shop, isPending, error, refetch, suspense } = useShopsShow(slug)
readOnServer({ suspense, error })
useSeoMeta({ title: () => shop.value?.name ?? 'Boutique', description: () => (shop.value ? `Les plats de ${shop.value.name}, à ${shop.value.city}.` : ''), ogImage: () => shop.value?.photo?.medium ?? undefined })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <header class="flex items-center gap-4"><span v-if="shop.photo" class="size-18 shrink-0 overflow-hidden rounded-card"><UiPhoto :photo="shop.photo" alt="" sizes="72px" /></span><div><h1 class="text-title font-bold">{{ shop.name }}</h1><IconLine :icon="MapPin" class="text-soft">{{ shop.city }}</IconLine><SaleShopRating :rating="shop.rating" /></div></header>
      <SaleFollowShop :shop />
      <template v-if="!shop.sales.length"><UiNotice>Pas de vente en ce moment.</UiNotice><SaleNextSale :next="shop.next_sale" /></template>
      <section v-for="sale in shop.sales" :key="sale.slug" class="grid gap-3">
        <IconTitle :icon="Clock">Commandez avant {{ sayMoment(sale.closes_at) }}</IconTitle>
        <IconLine v-for="slot in sale.slots" :key="slot.id" :icon="CalendarDays" class="text-soft">{{ saySlot(slot) }}</IconLine>
        <UiDishRow v-for="dish in sale.dishes" :key="dish.id" :name="dish.name" :price="dish.price" :photo="dish.photo" :left="dish.left" :href="`/vente/${sale.slug}`" />
      </section>
      <section v-if="shop.reviews.length" class="grid gap-3">
        <IconTitle :icon="Star">Avis</IconTitle>
        <UiCard v-for="review in shop.reviews" :key="review.id" class="grid gap-1"><p><b>{{ review.score }} sur 5</b>, {{ review.name }}</p><p v-if="review.comment">{{ review.comment }}</p><p v-if="review.reply" class="text-soft">Réponse : {{ review.reply }}</p><ReportDialog :id="review.id" type="rating" :name="`l’avis de ${review.name}`" /></UiCard>
      </section>
      <ReportDialog :id="shop.id" type="shop" :name="shop.name" />
    </template>
  </QueryState>
</template>
