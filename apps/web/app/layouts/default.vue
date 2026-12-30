<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Pages ouvertes à tous : en-tête, contenu, bas de page, et onglets sur téléphone.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
const route = useRoute()
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <SiteHeader />
    <!-- Une page de lecture ou de saisie reste étroite ; une page où l'on compare prend la largeur -->
    <main class="mx-auto grid w-full grow grid-cols-[minmax(0,1fr)] content-start gap-5 px-4 pt-5 pb-10" :class="route.meta.wide ? 'max-w-6xl' : 'max-w-150'"><slot /></main>
    <SiteFooter />
    <SiteTabs />
  </div>
</template>
