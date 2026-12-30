<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Onglets du téléphone, sous le pouce : accueil, commandes, panier, compte. Cachés pendant le paiement.
-->
<script setup lang="ts">
import { UiTabBar } from '@repas/ui'
import { CircleUser, House, ReceiptText, ShoppingBasket } from '@lucide/vue'

const route = useRoute()
const { count } = useBaskets()
const tabs = computed(() => [
  { href: '/', label: 'Accueil', icon: House },
  { href: '/mes-commandes', label: 'Commandes', icon: ReceiptText },
  { href: '/panier', label: 'Panier', icon: ShoppingBasket, badge: count.value },
  { href: '/compte', label: 'Compte', icon: CircleUser },
])
// Payer est une ligne droite : rien d'autre à toucher
const isPaying = computed(() => /\/commander$|^\/paiement-simule\//.test(route.path))
</script>

<template>
  <UiTabBar v-if="!isPaying" label="Menu du téléphone" :tabs :current="route.path" class="sticky bottom-0 z-20 pb-[env(safe-area-inset-bottom)] lg:hidden print:hidden" />
</template>
