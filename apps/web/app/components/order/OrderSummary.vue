<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 11:10
  @ Description: Récapitulatif d'une commande passée : quand, où, quels plats, combien.
-->
<script setup lang="ts">
import type { TrackingShow200 } from '@repas/contracts'
import { UiButton, UiCard } from '@repas/ui'
import { CalendarDays, MapPin, Navigation, ReceiptText, Store, Truck, UserRound } from '@lucide/vue'

const props = defineProps<{ order: TrackingShow200 }>()
const map = computed(() => directions(props.order.pickup_place))
</script>

<template>
  <UiCard class="grid gap-3 lg:p-5">
    <IconTitle :icon="order.mode === 'delivery' ? Truck : Store">{{ order.mode === 'delivery' ? 'Livraison' : 'Retrait' }}</IconTitle>
    <IconLine :icon="CalendarDays"><b class="inline-block first-letter:uppercase">{{ saySlot(order.slot) }}</b></IconLine>
    <template v-if="order.place">
      <IconLine :icon="MapPin">Livré : {{ order.place.description }}<span v-if="order.place.landmark" class="block text-soft">Près de {{ order.place.landmark }}</span></IconLine>
      <IconLine v-if="order.receiver_name" :icon="UserRound">Pour {{ order.receiver_name }}</IconLine>
    </template>
    <template v-else-if="order.pickup_place">
      <IconLine :icon="MapPin">À retirer : {{ order.pickup_place.description }}<span v-if="order.pickup_place.landmark" class="block text-soft">Près de {{ order.pickup_place.landmark }}</span></IconLine>
      <UiButton v-if="map" :href="map" variant="secondary"><Navigation :size="20" aria-hidden="true" />Itinéraire</UiButton>
    </template>
    <IconLine v-else :icon="MapPin">À retirer.{{ order.status === 'to_pay' ? ' L’adresse s’affiche après le paiement.' : '' }}</IconLine>
  </UiCard>
  <UiCard class="grid gap-3 lg:p-5">
    <IconTitle :icon="ReceiptText">Ma commande</IconTitle>
    <ul class="grid gap-2"><li v-for="(item, i) in order.items" :key="i" class="flex gap-2.5"><span class="grid h-7 min-w-7 shrink-0 place-items-center rounded-full bg-block px-1.5 text-help font-bold tabular-nums">{{ item.quantity }}</span><div><b>{{ item.name }}</b><p v-if="item.options.length" class="text-soft">{{ item.options.join(', ') }}</p></div></li></ul>
    <OrderAmounts :dishes="order.amounts.dishes" :delivery="order.mode === 'delivery' ? order.amounts.delivery : null" :payment-fee="order.amounts.payment_fee" />
  </UiCard>
</template>
