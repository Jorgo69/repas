<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Espace vendeuse : quatre onglets sous le pouce.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 23:45
-->
<script setup lang="ts">
import { UiTabBar } from '@repas/ui'
import { CalendarDays, House, Store, UtensilsCrossed, Wallet } from '@lucide/vue'

const route = useRoute()
const tabs = [
  { href: '/ma-boutique', label: 'Accueil', icon: House },
  { href: '/ma-boutique/ventes', label: 'Ventes', icon: CalendarDays },
  { href: '/ma-boutique/plats', label: 'Plats', icon: UtensilsCrossed },
  { href: '/ma-boutique/gains', label: 'Gains', icon: Wallet },
  { href: '/ma-boutique/fiche', label: 'Boutique', icon: Store },
]
/** L'onglet reste marqué dans ses sous-pages. */
const current = computed(() => tabs.findLast((tab) => route.path === tab.href || (tab.href !== '/ma-boutique' && route.path.startsWith(`${tab.href}/`)))?.href ?? '')
</script>

<template>
  <div class="mx-auto grid min-h-dvh max-w-150 grid-rows-[1fr_auto]">
    <main class="grid content-start gap-5 px-4 py-5"><slot /></main>
    <UiTabBar label="Ma boutique" :tabs :current class="sticky bottom-0 print:hidden pb-[env(safe-area-inset-bottom)]" />
  </div>
</template>
