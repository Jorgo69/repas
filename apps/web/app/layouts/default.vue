<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Pages ouvertes à tous : nom du site en haut, contenu étroit et lisible.
-->
<script setup lang="ts">
const { public: { appName } } = useRuntimeConfig()
</script>

<template>
  <div class="mx-auto grid min-h-dvh max-w-150 grid-rows-[auto_1fr]">
    <header class="flex min-h-14 items-center justify-between px-4">
      <NuxtLink to="/" class="text-sub font-bold text-link no-underline">{{ appName }}</NuxtLink>
      <NuxtLink to="/compte" class="flex min-h-12 items-center font-semibold text-link">Mon compte</NuxtLink>
    </header>
    <main class="grid content-start gap-5 px-4 pt-2 pb-8"><slot /></main>
  </div>
</template>
