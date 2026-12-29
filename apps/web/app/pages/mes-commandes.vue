<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Mes commandes, retrouvées avec mon numéro ou mon email.
-->
<script setup lang="ts">
import { useMeOrdersIndex } from '@repas/contracts'
import { UiButton, UiCard, UiEmpty, UiPill, money } from '@repas/ui'
import { ShoppingBag } from '@lucide/vue'

definePageMeta({ middleware: 'connecte' })
const { data, isPending, error, refetch } = useMeOrdersIndex()
</script>

<template>
  <PageTitle title="Mes commandes" back="/compte" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" title="Aucune commande" text="Vos commandes passées avec ce numéro ou cet email s’affichent ici." :icon="ShoppingBag"><UiButton href="/">Voir les plats</UiButton></UiEmpty>
    <ul v-else class="grid gap-3">
      <li v-for="order in data.data" :key="order.reference">
        <UiCard :href="`/suivi/${order.token}`" class="grid gap-1">
          <span class="flex items-start justify-between gap-3"><b>{{ order.summary }}</b><UiPill :state="order.status" /></span>
          <span>{{ order.shop_name }}, {{ sayDay(order.slot_starts_at) }}</span><span class="text-help text-soft">{{ order.reference }}, {{ money(order.total) }}</span>
        </UiCard>
      </li>
    </ul>
  </QueryState>
</template>
