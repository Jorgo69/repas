<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 11:10
  @ Description: Une commande dans la liste : plats, état, vendeuse, jour et total.
-->
<script setup lang="ts">
import type { MeOrdersIndex200 } from '@repas/contracts'
import { UiCard, UiPill, money } from '@repas/ui'
import { CalendarDays, ReceiptText, Store } from '@lucide/vue'

defineProps<{ order: MeOrdersIndex200['data'][number] }>()
</script>

<template>
  <UiCard :href="`/suivi/${order.token}`" class="h-full hover:border-link">
    <div class="grid gap-1.5">
      <div class="flex items-start justify-between gap-3"><b class="text-sub">{{ order.summary }}</b><UiPill :state="order.status" /></div>
      <IconLine :icon="Store">{{ order.shop_name }}</IconLine>
      <IconLine :icon="CalendarDays"><span class="inline-block first-letter:uppercase">{{ sayDay(order.slot_starts_at) }}</span></IconLine>
      <IconLine :icon="ReceiptText" class="text-soft">{{ order.reference }}, {{ money(order.total) }}</IconLine>
    </div>
  </UiCard>
</template>
