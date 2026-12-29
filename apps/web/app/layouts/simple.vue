<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Page seule, sans menu : le livreur n'a pas de compte.
-->
<script setup lang="ts">
const { public: { appName } } = useRuntimeConfig()
</script>

<template>
  <div class="mx-auto grid min-h-dvh max-w-150 grid-rows-[auto_1fr]">
    <header class="flex min-h-14 items-center px-4 text-sub font-bold text-link">{{ appName }}</header>
    <main class="grid content-start gap-5 px-4 pt-2 pb-8"><slot /></main>
  </div>
</template>
