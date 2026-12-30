<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Pages ouvertes à tous : nom du site en haut, contenu étroit et lisible.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 07:57
-->
<script setup lang="ts">
const route = useRoute()
const { public: { appName } } = useRuntimeConfig()
</script>

<template>
  <!-- L'accueil montre plusieurs plats côte à côte sur un grand écran ; les autres pages restent étroites -->
  <div class="mx-auto grid min-h-dvh grid-cols-[minmax(0,1fr)] grid-rows-[auto_1fr_auto]" :class="route.meta.wide ? 'max-w-6xl' : 'max-w-150'">
    <header class="flex min-h-14 items-center justify-between px-4">
      <NuxtLink to="/" class="text-sub font-bold text-link no-underline">{{ appName }}</NuxtLink>
      <NuxtLink to="/compte" class="flex min-h-12 items-center font-semibold text-link">Mon compte</NuxtLink>
    </header>
    <main class="grid grid-cols-[minmax(0,1fr)] content-start gap-5 px-4 pt-2 pb-8"><slot /></main>
    <!-- La page de suivi a son propre bouton : il sait de quelle commande on parle -->
    <footer v-if="!route.path.startsWith('/suivi/')" class="flex justify-center border-t border-line px-4 py-1"><HelpDialog /></footer>
  </div>
</template>
