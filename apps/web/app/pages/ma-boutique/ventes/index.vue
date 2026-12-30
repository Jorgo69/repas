<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Ventes de la vendeuse : en cours, à venir, passées, et ses semaines types.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { UiButton, UiCard, UiEmpty, UiPill } from '@repas/ui'
import { CalendarDays, CalendarPlus, History, Repeat } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { sales, plans } = useSales()
const all = computed(() => sales.data.value?.data ?? [])
const current = computed(() => all.value.filter((sale) => !['done', 'cancelled'].includes(sale.status)))
const past = computed(() => all.value.filter((sale) => ['done', 'cancelled'].includes(sale.status)))
</script>

<template>
  <PageTitle title="Mes ventes"><template #action><UiButton href="/ma-boutique/ventes/nouvelle"><CalendarPlus :size="20" aria-hidden="true" />Nouvelle vente</UiButton></template></PageTitle>
  <QueryState :pending="sales.isPending.value" :error="sales.error.value" @retry="sales.refetch()">
    <UiEmpty v-if="!all.length && !plans.data.value?.data.length" title="Pas encore de vente" text="Réglez votre semaine une seule fois. Elle se répète toute seule." :icon="CalendarDays" />
    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6" :class="Boolean(plans.data.value?.data.length) && 'xl:grid-cols-[minmax(0,1fr)_20rem]'">
      <ul v-if="current.length" aria-label="Ventes en cours" class="grid gap-3 lg:grid-cols-2 lg:gap-4"><li v-for="sale in current" :key="sale.id"><ShopSaleCard :sale /></li></ul>
      <p v-else-if="all.length || plans.data.value?.data.length" class="text-soft">Aucune vente en cours.</p>
      <section v-if="plans.data.value?.data.length" class="grid gap-3">
        <IconTitle :icon="Repeat">Mes semaines</IconTitle>
        <UiCard v-for="plan in plans.data.value.data" :key="plan.id" :href="`/ma-boutique/ventes/semaine/${plan.id}`" class="hover:border-link"><span class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1"><b>{{ plan.name }}</b><UiPill :tone="plan.status === 'active' ? 'ok' : 'wait'">{{ plan.status === 'active' ? 'Chaque semaine' : 'En pause' }}</UiPill></span></UiCard>
      </section>
    </div>
    <details v-if="past.length">
      <summary class="min-h-12 cursor-pointer content-center font-semibold text-link"><History :size="20" class="mr-2 inline" aria-hidden="true" />Ventes passées ({{ past.length }})</summary>
      <ul class="grid gap-3 lg:grid-cols-2 xl:grid-cols-3"><li v-for="sale in past" :key="sale.id"><UiCard :href="`/ma-boutique/ventes/${sale.id}`" class="hover:border-link"><span class="flex items-center justify-between gap-3"><span>{{ capital(sayDay(sale.closes_at)) }}</span><UiPill :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill></span></UiCard></li></ul>
    </details>
  </QueryState>
</template>
