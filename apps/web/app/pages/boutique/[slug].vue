<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Page fixe d'une boutique, avec ses ventes ouvertes.
-->
<script setup lang="ts">
import { useShopsShow } from '@repas/contracts'
import { UiDishRow, UiNotice, UiPhoto } from '@repas/ui'

const slug = String(useRoute().params.slug)
const { data: shop, isPending, error, refetch, suspense } = useShopsShow(slug)
onServerPrefetch(suspense)
useSeoMeta({ title: () => shop.value?.name ?? 'Boutique', description: () => (shop.value ? `Les plats de ${shop.value.name}, à ${shop.value.city}.` : ''), ogImage: () => shop.value?.photo?.medium ?? undefined })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <header class="flex items-center gap-4"><span v-if="shop.photo" class="size-18 shrink-0 overflow-hidden rounded-card"><UiPhoto :photo="shop.photo" alt="" sizes="72px" /></span><div><h1 class="text-title font-bold">{{ shop.name }}</h1><p class="text-soft">{{ shop.city }}</p></div></header>
      <template v-if="!shop.sales.length"><UiNotice>Pas de vente en ce moment.</UiNotice><SaleNextSale :next="shop.next_sale" /></template>
      <section v-for="sale in shop.sales" :key="sale.slug" class="grid gap-3">
        <h2 class="text-sub font-bold">Commandez avant {{ sayMoment(sale.closes_at) }}</h2>
        <p class="text-soft">{{ sale.slots.map(saySlot).join(' ; ') }}</p>
        <UiDishRow v-for="dish in sale.dishes" :key="dish.id" :name="dish.name" :price="dish.price" :photo="dish.photo" :left="dish.left" :href="`/vente/${sale.slug}`" />
      </section>
    </template>
  </QueryState>
</template>
