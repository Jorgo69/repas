<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Un groupe de la planche : son titre et une grille.
-->
<script setup lang="ts">
defineProps<{ title: string }>()
</script>

<template>
  <section class="grid gap-3.5 border-t border-line pt-3.5">
    <h2 class="text-sub font-bold">{{ title }}</h2>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] items-start gap-5"><slot /></div>
  </section>
</template>
