<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Place réservée pendant le chargement, pour que la page ne saute pas.
-->
<script setup lang="ts">
withDefaults(defineProps<{ lines?: number }>(), { lines: 3 })
</script>

<template>
  <div role="status" aria-label="Chargement" class="grid gap-3">
    <div v-for="line in lines" :key="line" class="flex items-center gap-3 rounded-card border border-line p-3.5">
      <span class="size-18 shrink-0 rounded-control bg-line" />
      <span class="grid grow gap-2.5"><span class="h-3.5 w-3/4 rounded bg-line" /><span class="h-3.5 w-1/2 rounded bg-line" /></span>
    </div>
  </div>
</template>
