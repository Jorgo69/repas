<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Étiquettes à imprimer et à coller : prénom, plats, choix, référence.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { UiButton } from '@repas/ui'
import { Printer } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const route = useRoute()
const id = String(route.params.id)
const { query } = useSaleOrders(id)
const orders = computed(() => (query.data.value?.orders ?? []).filter((order) => isRunning(order) && (!route.query.jour || order.slot_id === route.query.jour)))
const print = (): void => window.print()
</script>

<template>
  <PageTitle title="Étiquettes" :back="`/ma-boutique/ventes/${id}/commandes`" class="print:hidden" />
  <QueryState :pending="query.isPending.value" :error="query.data.value ? null : query.error.value" :empty="!orders.length" empty-text="Aucune étiquette à imprimer" @retry="query.refetch()">
    <UiButton class="print:hidden lg:w-fit" @click="print"><Printer :size="20" aria-hidden="true" />Imprimer</UiButton>
    <ul class="grid grid-cols-2 gap-2 lg:grid-cols-3 print:grid-cols-2">
      <li v-for="order in orders" :key="order.id" class="grid content-start gap-1 rounded-control border border-line p-3 break-inside-avoid print:border-black print:text-black">
        <b class="text-sub">{{ order.name }}</b>
        <p v-for="(item, i) in order.items" :key="i"><b>{{ item.quantity }} {{ item.name }}</b><br v-if="item.options.length" />{{ item.options.join(', ') }}</p>
        <p class="text-help">{{ order.mode === 'delivery' ? 'Livraison' : 'Retrait' }}, {{ order.reference }}</p>
      </li>
    </ul>
  </QueryState>
</template>
