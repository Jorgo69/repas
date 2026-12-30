<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 13:54
  @ Description: Une vente dans la liste ou sur l'accueil : photos, état, heure limite et part déjà commandée.
-->
<script setup lang="ts">
import type { MyShopSalesIndex200DataItem } from '@repas/contracts'
import { UiCard, UiPhoto, UiPill } from '@repas/ui'
import { Clock } from '@lucide/vue'

const props = defineProps<{ sale: MyShopSalesIndex200DataItem; /** Montre chaque plat, avec ce qui est déjà pris */ detailed?: boolean }>()
const MAX_PHOTOS = 4
const sum = (key: 'taken_quantity' | 'max_quantity'): number => props.sale.dishes.reduce((all, dish) => all + dish[key], 0)
/** Part commandée, pour la longueur de la barre. */
const share = (taken: number, max: number): string => `${max ? Math.min(100, (taken / max) * 100) : 0}%`
</script>

<template>
  <UiCard :href="`/ma-boutique/ventes/${sale.id}`" class="h-full hover:border-link lg:p-5">
    <span class="grid gap-3">
      <span class="flex items-start justify-between gap-3">
        <span class="flex -space-x-3"><span v-for="dish in sale.dishes.slice(0, MAX_PHOTOS)" :key="dish.id" class="size-14 overflow-hidden rounded-full border-2 border-page"><UiPhoto :photo="dish.photo" alt="" sizes="56px" /></span></span>
        <UiPill :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill>
      </span>
      <b class="text-sub">{{ sale.dishes.map((dish) => dish.name).join(', ') }}</b>
      <span class="flex items-start gap-2"><Clock :size="20" class="mt-0.5 shrink-0 text-link" aria-hidden="true" />{{ sale.status === 'ready' ? `Ouvre ${sayMoment(sale.opens_at)}` : `Commandes jusqu’à ${sayMoment(sale.closes_at)}` }}</span>
      <template v-if="detailed">
        <span v-for="dish in sale.dishes" :key="dish.id" class="grid gap-1">
          <span class="flex justify-between gap-3"><span>{{ dish.name }}</span><span class="shrink-0 tabular-nums">{{ dish.taken_quantity }} sur {{ dish.max_quantity }}</span></span>
          <span class="h-2 overflow-hidden rounded-full bg-block" aria-hidden="true"><span class="block h-full bg-ok" :style="{ width: share(dish.taken_quantity, dish.max_quantity) }" /></span>
        </span>
      </template>
      <span v-else class="grid gap-1">
        <span class="text-help text-soft">{{ counted(sum('taken_quantity')) }} sur {{ sum('max_quantity') }}</span>
        <span class="h-2 overflow-hidden rounded-full bg-block" aria-hidden="true"><span class="block h-full bg-ok" :style="{ width: share(sum('taken_quantity'), sum('max_quantity')) }" /></span>
      </span>
    </span>
  </UiCard>
</template>
