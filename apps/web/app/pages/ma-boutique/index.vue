<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Accueil de la vendeuse : où en est son compte, et la seule chose à faire ensuite.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 00:30
-->
<script setup lang="ts">
import { useMyShopClaimsIndex, useMyShopDishesIndex, useMyShopFollowersCount } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, UiPill } from '@repas/ui'
import { Check, Circle } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: shop, isPending, error, refetch } = useShop()
const { data: dishes } = useMyShopDishesIndex()
const { data: claims } = useMyShopClaimsIndex()
const toAnswer = computed(() => claims.value?.data.filter((one) => one.status === 'reported').length ?? 0)
const { data: followers } = useMyShopFollowersCount()
const { sales, plans } = useSales()
const sale = computed(() => sales.data.value?.data.find((one) => !['done', 'cancelled'].includes(one.status)))
const steps = computed(() => (shop.value ? [
  { label: 'Votre boutique', done: true, href: '/ma-boutique/fiche' },
  { label: 'Pièce et numéro de retrait', done: !needsPapers(shop.value), href: '/ma-boutique/verification' },
  { label: 'Premier plat', done: Boolean(dishes.value?.data.length), href: '/ma-boutique/plats/nouveau' },
  { label: 'Ma semaine de vente', done: Boolean(sales.data.value?.data.length || plans.data.value?.data.length), href: '/ma-boutique/ventes/nouvelle' },
] : []))
const next = computed(() => steps.value.find((step) => !step.done))
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <div class="flex items-start justify-between gap-3"><PageTitle :title="shop.name" /><UiPill :state="shop.status" /></div>
      <UiNotice v-if="shop.status === 'to_review'" tone="wait">Nous vérifions votre compte. Préparez vos plats en attendant.</UiNotice>
      <UiNotice v-else-if="shop.status_reason" tone="error">{{ shop.status_reason }}</UiNotice>
      <UiCard v-if="claims?.data.length" href="/ma-boutique/problemes" class="flex items-center justify-between gap-3"><b>Problèmes signalés</b><UiPill v-if="toAnswer" tone="wait">{{ toAnswer }} à répondre</UiPill></UiCard>
      <UiButton v-if="shop.status === 'to_fix'" href="/ma-boutique/verification" block>Corriger</UiButton>
      <UiCard v-if="next && !['refused', 'suspended'].includes(shop.status)" class="grid gap-3">
        <h2 class="text-sub font-bold">Avant votre première vente</h2>
        <ul class="grid gap-2">
          <li v-for="step in steps" :key="step.label" class="flex items-center gap-2"><component :is="step.done ? Check : Circle" :size="20" :class="step.done ? 'text-ok' : 'text-soft'" aria-hidden="true" />{{ step.label }}<span class="sr-only">{{ step.done ? ', fait' : ', à faire' }}</span></li>
        </ul>
        <UiButton v-if="shop.status !== 'to_fix'" :href="next.href" block>{{ next.label }}</UiButton>
      </UiCard>
      <UiNotice v-if="shop.status === 'approved' && next" tone="ok">Votre compte est validé.</UiNotice>
      <UiCard v-if="sale" :href="`/ma-boutique/ventes/${sale.id}`" class="grid gap-1">
        <span class="flex items-start justify-between gap-3"><b>{{ sale.dishes.map((dish) => dish.name).join(', ') }}</b><UiPill :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill></span>
        <span>{{ sale.status === 'ready' ? `Ouvre ${sayMoment(sale.opens_at)}` : `Commandes jusqu’à ${sayMoment(sale.closes_at)}` }}</span>
      </UiCard>
      <p v-if="followers?.count" class="text-soft"><b>{{ followers.count }}</b> {{ followers.count > 1 ? 'personnes vous suivent. Elles reçoivent' : 'personne vous suit. Elle reçoit' }} un email à chaque vente.</p>
    </template>
  </QueryState>
</template>
