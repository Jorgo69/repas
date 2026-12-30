<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Partie du panier qui vient d'une vendeuse : ses plats, son heure limite, et de quoi la payer.
-->
<script setup lang="ts">
import { UiButton, UiCard, UiNotice, money } from '@repas/ui'
import { ArrowRight, Clock, Store, Truck } from '@lucide/vue'

const props = defineProps<{ slug: string }>()
const { sale, query, lines, total, setQuantity } = useCart(props.slug)
</script>

<template>
  <section :aria-label="sale?.shop.name ?? 'Vendeuse'">
    <QueryState :pending="query.isPending.value" :error="query.error.value" @retry="query.refetch()">
      <UiCard v-if="sale && lines.length" class="grid gap-4">
        <header class="grid gap-1.5 border-b border-line pb-3">
          <h2><NuxtLink :to="`/boutique/${sale.shop.slug}`" class="flex min-h-12 w-fit items-center gap-2 text-sub font-bold text-link"><Store :size="22" aria-hidden="true" />{{ sale.shop.name }}</NuxtLink></h2>
          <IconLine :icon="Clock"><b>Commandez avant {{ sayMoment(sale.closes_at) }}</b></IconLine>
          <IconLine :icon="sale.allows_delivery ? Truck : Store">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ sale.slots.map((slot) => sayDay(slot.starts_at)).join(' ou ') }}</IconLine>
        </header>
        <ul class="grid gap-5"><li v-for="line in lines" :key="line.index"><CartLine :line @change="setQuantity(line.index, $event)" /></li></ul>
        <UiNotice v-if="sale.state === 'paused'" tone="wait">Cette vendeuse a arrêté les commandes pour le moment. Vos plats restent ici.</UiNotice>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
          <NuxtLink :to="`/vente/${slug}`" class="flex min-h-12 items-center font-semibold text-link">Ajouter un autre plat</NuxtLink>
          <UiButton v-if="sale.state === 'open'" :href="`/vente/${slug}/commander`" class="grow sm:grow-0">Commander, {{ money(total) }}<ArrowRight :size="20" aria-hidden="true" /></UiButton>
        </footer>
      </UiCard>
    </QueryState>
  </section>
</template>
