<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Avancement d'un parcours court : « Étape 2 sur 3 ».
-->
<script setup lang="ts">
defineProps<{ current: number; total: number }>()
</script>

<template>
  <div class="grid gap-1.5">
    <p class="text-help text-soft">Étape {{ current }} sur {{ total }}</p>
    <div class="grid auto-cols-fr grid-flow-col gap-1.5" aria-hidden="true">
      <span v-for="step in total" :key="step" class="h-1.5 rounded-full" :class="step <= current ? 'bg-action' : 'bg-line'" />
    </div>
  </div>
</template>
