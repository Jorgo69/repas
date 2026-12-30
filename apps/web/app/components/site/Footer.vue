<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Bas de page : aide, vendre, conditions.
-->
<script setup lang="ts">
import { FileText, LifeBuoy, Store } from '@lucide/vue'

const route = useRoute()
const LINKS = [
  { to: '/vendre', label: 'Vendre mes plats', icon: Store },
  { to: '/conditions-client', label: 'Conditions client', icon: FileText },
  { to: '/conditions-vendeur', label: 'Conditions vendeuse', icon: FileText },
]
const STYLE = 'flex min-h-12 items-center gap-2 font-semibold text-link no-underline hover:underline'
</script>

<template>
  <footer class="border-t border-line bg-block print:hidden">
    <div class="mx-auto flex max-w-6xl flex-wrap gap-x-7 px-4 py-3">
      <!-- La page de suivi a son propre bouton : il sait de quelle commande on parle -->
      <HelpDialog v-if="!route.path.startsWith('/suivi/')"><button type="button" :class="STYLE"><LifeBuoy :size="20" aria-hidden="true" />Besoin d’aide</button></HelpDialog>
      <NuxtLink v-for="link in LINKS" :key="link.to" :to="link.to" :class="STYLE"><component :is="link.icon" :size="20" aria-hidden="true" />{{ link.label }}</NuxtLink>
    </div>
  </footer>
</template>
