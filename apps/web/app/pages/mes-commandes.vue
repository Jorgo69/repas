<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Mes commandes, retrouvées avec mon numéro ou mon email.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { useMeOrdersIndex } from '@repas/contracts'
import { UiButton, UiEmpty } from '@repas/ui'
import { CookingPot, History, ShoppingBag } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', wide: true })
const { data, isPending, error, refetch } = useMeOrdersIndex()
/** Ce qui arrive encore d'abord ; le reste sert à retrouver. */
const groups = computed(() => {
  const all = data.value?.data ?? []
  const live = (order: { status: string }): boolean => order.status === 'to_pay' || isRunning(order)
  return [{ title: 'En cours', icon: CookingPot, orders: all.filter(live) }, { title: 'Passées', icon: History, orders: all.filter((order) => !live(order)) }].filter((group) => group.orders.length)
})
</script>

<template>
  <PageTitle title="Mes commandes" back="/compte" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" title="Aucune commande" text="Vos commandes passées avec ce numéro ou cet email s’affichent ici." :icon="ShoppingBag"><UiButton href="/">Voir les plats</UiButton></UiEmpty>
    <template v-else>
      <section v-for="group in groups" :key="group.title" :aria-label="group.title" class="grid gap-3">
        <IconTitle :icon="group.icon">{{ group.title }}</IconTitle>
        <ul class="grid gap-3 lg:grid-cols-2"><li v-for="order in group.orders" :key="order.reference"><OrderListCard :order /></li></ul>
      </section>
    </template>
  </QueryState>
</template>
