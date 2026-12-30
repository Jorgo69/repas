<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Accueil de la vendeuse : où en est son compte, et la seule chose à faire ensuite.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { useMyShopClaimsIndex, useMyShopDishesIndex, useMyShopEarningsShow, useMyShopFollowersCount, useMyShopRatingsIndex } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, UiPill, money } from '@repas/ui'
import { CalendarDays, CalendarPlus, Check, Circle, CircleAlert, ListChecks, Pencil, Plus, ShoppingBasket, Star, Users, Wallet } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: shop, isPending, error, refetch } = useShop()
const { data: dishes } = useMyShopDishesIndex()
const { data: claims } = useMyShopClaimsIndex()
const toAnswer = computed(() => claims.value?.data.filter((one) => one.status === 'reported').length ?? 0)
const { data: earnings } = useMyShopEarningsShow()
const { data: ratings } = useMyShopRatingsIndex()
const { data: followers } = useMyShopFollowersCount()
const { sales, plans } = useSales()
const sale = computed(() => sales.data.value?.data.find((one) => !['done', 'cancelled'].includes(one.status)))
const taken = computed(() => sale.value?.dishes.reduce((sum, dish) => sum + dish.taken_quantity, 0) ?? 0)
const places = computed(() => sale.value?.dishes.reduce((sum, dish) => sum + dish.max_quantity, 0) ?? 0)
// Avant d'avoir tout lu, on ne dit pas à une vendeuse installée qu'il lui reste des étapes
const loaded = computed(() => Boolean(dishes.value && sales.data.value && plans.data.value))
const steps = computed(() => (shop.value ? [
  { label: 'Votre boutique', done: true, href: '/ma-boutique/fiche' },
  { label: 'Pièce et numéro de retrait', done: !needsPapers(shop.value), href: '/ma-boutique/verification' },
  { label: 'Premier plat', done: Boolean(dishes.value?.data.length), href: '/ma-boutique/plats/nouveau' },
  { label: 'Ma semaine de vente', done: Boolean(sales.data.value?.data.length || plans.data.value?.data.length), href: '/ma-boutique/ventes/nouvelle' },
] : []))
const next = computed(() => (loaded.value ? steps.value.find((step) => !step.done) : undefined))
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <div class="flex items-start justify-between gap-3"><PageTitle :title="shop.name" /><UiPill :state="shop.status" /></div>
      <ul v-if="loaded && !next" aria-label="En bref" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <li v-if="sale"><ShopFigureCard :href="`/ma-boutique/ventes/${sale.id}${taken ? '/commandes' : ''}`" :icon="ShoppingBasket" label="Commandés" :value="`${taken} sur ${places}`" /></li>
        <li v-if="earnings"><ShopFigureCard href="/ma-boutique/gains" :icon="Wallet" label="Disponible" :value="money(earnings.available)" /></li>
        <li v-if="ratings"><ShopFigureCard href="/ma-boutique/avis" :icon="Star" label="Avis" :value="ratings.average ? `${ratings.average.toLocaleString('fr-FR')} sur 5` : 'Pas encore'" /></li>
        <li v-if="followers"><ShopFigureCard href="/ma-boutique/fiche" :icon="Users" label="Vous suivent" :value="String(followers.count)" /></li>
      </ul>
      <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem] xl:gap-6">
        <div class="grid gap-4">
          <UiNotice v-if="shop.status === 'to_review'" tone="wait">Nous vérifions votre compte. Préparez vos plats en attendant.</UiNotice>
          <UiNotice v-else-if="shop.status_reason" tone="error">{{ shop.status_reason }}</UiNotice>
          <UiButton v-if="shop.status === 'to_fix'" href="/ma-boutique/verification" block><Pencil :size="20" aria-hidden="true" />Corriger</UiButton>
          <UiNotice v-if="shop.status === 'approved' && next" tone="ok">Votre compte est validé.</UiNotice>
          <UiCard v-if="next && !['refused', 'suspended'].includes(shop.status)" class="grid gap-3 lg:p-5">
            <IconTitle :icon="ListChecks">Avant votre première vente</IconTitle>
            <ul class="grid gap-2">
              <li v-for="step in steps" :key="step.label" class="flex items-center gap-2"><component :is="step.done ? Check : Circle" :size="20" :class="step.done ? 'text-ok' : 'text-soft'" aria-hidden="true" />{{ step.label }}<span class="sr-only">{{ step.done ? ', fait' : ', à faire' }}</span></li>
            </ul>
            <UiButton v-if="shop.status !== 'to_fix'" :href="next.href" block>{{ next.label }}</UiButton>
          </UiCard>
          <section v-if="sale" aria-label="Vente en cours" class="grid gap-3"><IconTitle :icon="CalendarDays">Vente en cours</IconTitle><ShopSaleCard :sale detailed /></section>
        </div>
        <div v-if="claims?.data.length || !next" class="grid gap-3">
          <EntryCard v-if="claims?.data.length" href="/ma-boutique/problemes" :icon="CircleAlert" title="Problèmes signalés" :text="toAnswer ? `${toAnswer} à répondre` : 'Tout est répondu'" />
          <template v-if="loaded && !next">
            <UiButton href="/ma-boutique/ventes/nouvelle" block><CalendarPlus :size="20" aria-hidden="true" />Nouvelle vente</UiButton>
            <UiButton href="/ma-boutique/plats/nouveau" variant="secondary" block><Plus :size="20" aria-hidden="true" />Ajouter un plat</UiButton>
          </template>
          <IconLine v-if="followers?.count" :icon="Users" class="text-soft">{{ followers.count > 1 ? 'Les personnes qui vous suivent reçoivent' : 'La personne qui vous suit reçoit' }} un email à chaque vente.</IconLine>
        </div>
      </div>
    </template>
  </QueryState>
</template>
