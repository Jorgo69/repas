<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Espace vendeuse : onglets sous le pouce sur téléphone, menu fixe à gauche sur grand écran.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { useMyShopClaimsIndex } from '@repas/contracts'
import { UiTabBar } from '@repas/ui'
import { CalendarDays, CircleAlert, House, Star, Store, UtensilsCrossed, Wallet } from '@lucide/vue'

const route = useRoute()
const { data: shop } = useShop()
const { data: claims } = useMyShopClaimsIndex()
const toAnswer = computed(() => claims.value?.data.filter((one) => one.status === 'reported').length ?? 0)
const tabs = computed(() => [
  { href: '/ma-boutique', label: 'Accueil', icon: House },
  { href: '/ma-boutique/ventes', label: 'Ventes', icon: CalendarDays },
  { href: '/ma-boutique/plats', label: 'Plats', icon: UtensilsCrossed },
  { href: '/ma-boutique/gains', label: 'Gains', icon: Wallet },
  { href: '/ma-boutique/fiche', label: 'Boutique', icon: Store },
])
// Grand écran : la place de montrer aussi ce qui se cache derrière l'accueil et la fiche
const links = computed(() => [
  ...tabs.value,
  { href: '/ma-boutique/avis', label: 'Avis', icon: Star },
  { href: '/ma-boutique/problemes', label: 'Problèmes', icon: CircleAlert, badge: toAnswer.value },
])
/** Le lien reste marqué dans ses sous-pages ; les réglages appartiennent à la fiche. */
function find(all: { href: string }[]): string {
  if (['/ma-boutique/livraison', '/ma-boutique/verification'].includes(route.path)) return '/ma-boutique/fiche'
  return all.findLast((one) => route.path === one.href || (one.href !== '/ma-boutique' && route.path.startsWith(`${one.href}/`)))?.href ?? ''
}
</script>

<template>
  <div class="grid min-h-dvh grid-cols-[minmax(0,1fr)] grid-rows-[1fr_auto] lg:grid-cols-[15.5rem_minmax(0,1fr)] lg:grid-rows-1 print:block">
    <ShopSideNav :links :current="find(links)" :shop="shop?.name" :page="shop?.status === 'approved' ? `/boutique/${shop.slug}` : null" />
    <main class="mx-auto grid w-full max-w-150 grid-cols-[minmax(0,1fr)] content-start gap-5 px-4 py-5 lg:max-w-6xl lg:px-8 lg:py-8"><slot /></main>
    <UiTabBar label="Ma boutique" :tabs :current="find(tabs)" class="sticky bottom-0 z-20 pb-[env(safe-area-inset-bottom)] lg:hidden print:hidden" />
  </div>
</template>
