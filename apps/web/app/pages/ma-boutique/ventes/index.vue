<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Ventes de la vendeuse : en cours, à venir, passées, et ses semaines types.
-->
<script setup lang="ts">
import { UiButton, UiCard, UiEmpty, UiPill } from '@repas/ui'
import { CalendarDays } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { sales, plans } = useSales()
const all = computed(() => sales.data.value?.data ?? [])
const current = computed(() => all.value.filter((sale) => !['done', 'cancelled'].includes(sale.status)))
const past = computed(() => all.value.filter((sale) => ['done', 'cancelled'].includes(sale.status)))
</script>

<template>
  <PageTitle title="Mes ventes" />
  <QueryState :pending="sales.isPending.value" :error="sales.error.value" @retry="sales.refetch()">
    <UiEmpty v-if="!all.length && !plans.data.value?.data.length" title="Pas encore de vente" text="Réglez votre semaine une seule fois. Elle se répète toute seule." :icon="CalendarDays" />
    <ul v-if="current.length" class="grid gap-3">
      <li v-for="sale in current" :key="sale.id">
        <UiCard :href="`/ma-boutique/ventes/${sale.id}`" class="grid gap-1">
          <span class="flex items-start justify-between gap-3"><b>{{ sale.dishes.map((dish) => dish.name).join(', ') }}</b><UiPill :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill></span>
          <span v-if="sale.status === 'ready'">Ouvre {{ sayMoment(sale.opens_at) }}</span>
          <span v-else>Commandes jusqu’à {{ sayMoment(sale.closes_at) }}</span>
          <span class="text-help text-soft">{{ counted(sale.dishes.reduce((sum, dish) => sum + dish.taken_quantity, 0)) }} sur {{ sale.dishes.reduce((sum, dish) => sum + dish.max_quantity, 0) }}</span>
        </UiCard>
      </li>
    </ul>
    <UiButton href="/ma-boutique/ventes/nouvelle" block>Nouvelle vente</UiButton>
    <section v-if="plans.data.value?.data.length" class="grid gap-3">
      <h2 class="text-sub font-bold">Mes semaines</h2>
      <UiCard v-for="plan in plans.data.value.data" :key="plan.id" :href="`/ma-boutique/ventes/semaine/${plan.id}`" class="flex items-center justify-between gap-3"><b>{{ plan.name }}</b><UiPill :tone="plan.status === 'active' ? 'ok' : 'wait'">{{ plan.status === 'active' ? 'Chaque semaine' : 'En pause' }}</UiPill></UiCard>
    </section>
    <details v-if="past.length">
      <summary class="min-h-12 cursor-pointer content-center font-semibold text-link">Ventes passées</summary>
      <ul class="grid gap-3"><li v-for="sale in past" :key="sale.id"><UiCard :href="`/ma-boutique/ventes/${sale.id}`" class="flex justify-between gap-3"><span>{{ sayDay(sale.closes_at) }}</span><UiPill :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill></UiCard></li></ul>
    </details>
  </QueryState>
</template>
