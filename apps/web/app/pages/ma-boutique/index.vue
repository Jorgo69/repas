<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Accueil de la vendeuse : où en est son compte, et la seule chose à faire ensuite.
-->
<script setup lang="ts">
import { useMyShopDishesIndex } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, UiPill } from '@repas/ui'
import { Check, Circle } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: shop, isPending, error, refetch } = useShop()
const { data: dishes } = useMyShopDishesIndex()
const steps = computed(() => (shop.value ? [
  { label: 'Votre boutique', done: true, href: '/ma-boutique/fiche' },
  { label: 'Pièce et numéro de retrait', done: !needsPapers(shop.value), href: '/ma-boutique/verification' },
  { label: 'Premier plat', done: Boolean(dishes.value?.data.length), href: '/ma-boutique/plats/nouveau' },
] : []))
const next = computed(() => steps.value.find((step) => !step.done))
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <div class="flex items-start justify-between gap-3"><PageTitle :title="shop.name" /><UiPill :state="shop.status" /></div>
      <UiNotice v-if="shop.status === 'to_review'" tone="wait">Nous vérifions votre compte. Préparez vos plats en attendant.</UiNotice>
      <UiNotice v-else-if="shop.status_reason" tone="error">{{ shop.status_reason }}</UiNotice>
      <UiButton v-if="shop.status === 'to_fix'" href="/ma-boutique/verification" block>Corriger</UiButton>
      <UiCard v-if="next && !['refused', 'suspended'].includes(shop.status)" class="grid gap-3">
        <h2 class="text-sub font-bold">Avant votre première vente</h2>
        <ul class="grid gap-2">
          <li v-for="step in steps" :key="step.label" class="flex items-center gap-2"><component :is="step.done ? Check : Circle" :size="20" :class="step.done ? 'text-ok' : 'text-soft'" aria-hidden="true" />{{ step.label }}<span class="sr-only">{{ step.done ? ', fait' : ', à faire' }}</span></li>
        </ul>
        <UiButton v-if="shop.status !== 'to_fix'" :href="next.href" block>{{ next.label }}</UiButton>
      </UiCard>
      <UiNotice v-else-if="shop.status === 'approved'" tone="ok">Votre compte est validé.</UiNotice>
    </template>
  </QueryState>
</template>
