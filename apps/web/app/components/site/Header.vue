<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: En-tête du site : nom, ville, recherche, puis compte et panier sur grand écran. Sur téléphone, ces derniers sont sous le pouce.
-->
<script setup lang="ts">
import { CircleUser, CookingPot, ReceiptText, ShoppingBasket, Store } from '@lucide/vue'

const { public: { appName } } = useRuntimeConfig()
const route = useRoute()
const { count } = useBaskets()
/** Là où l'on choisit, la recherche reste visible sur téléphone ; ailleurs elle gênerait. */
const isBrowsing = computed(() => /^\/($|boutique\/|vente\/[^/]+$)/.test(route.path))
const LINKS = [
  { to: '/vendre', label: 'Vendre', icon: Store },
  { to: '/mes-commandes', label: 'Commandes', icon: ReceiptText },
  { to: '/compte', label: 'Compte', icon: CircleUser },
]
</script>

<template>
  <header class="border-b border-line bg-page lg:sticky lg:top-0 lg:z-30 print:hidden">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 px-4 lg:flex-nowrap lg:py-2.5">
      <NuxtLink to="/" class="flex min-h-14 items-center gap-2 text-title font-bold text-link no-underline"><CookingPot :size="28" aria-hidden="true" />{{ appName }}</NuxtLink>
      <SiteCity class="ml-auto lg:ml-0" />
      <SiteSearch class="order-last w-full pb-3 lg:order-none lg:block lg:w-auto lg:grow lg:pb-0" :class="!isBrowsing && 'hidden'" />
      <nav aria-label="Menu principal" class="hidden items-center lg:flex">
        <NuxtLink v-for="link in LINKS" :key="link.to" :to="link.to" class="grid min-h-12 content-center justify-items-center rounded-control px-3 text-help font-semibold text-ink no-underline hover:bg-block" active-class="text-link"><component :is="link.icon" :size="22" aria-hidden="true" />{{ link.label }}</NuxtLink>
        <NuxtLink to="/panier" class="relative ml-2 flex min-h-12 items-center gap-2 rounded-control bg-action px-4 font-semibold text-on-action no-underline hover:bg-action-hover">
          <ShoppingBasket :size="22" aria-hidden="true" />Panier<span v-if="count" class="min-w-6 rounded-full bg-maize px-1.5 text-center text-help leading-6 font-bold text-on-maize tabular-nums">{{ count }}<span class="sr-only"> {{ count > 1 ? 'plats' : 'plat' }}</span></span>
        </NuxtLink>
      </nav>
    </div>
  </header>
</template>
