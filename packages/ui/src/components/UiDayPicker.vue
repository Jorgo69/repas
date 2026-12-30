<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:30
  @ Description: Jours de livraison à toucher, sur une ligne qui glisse. Le jour choisi est en maïs, couleur de la livraison partout ailleurs.
-->
<script setup lang="ts">
defineProps<{ label: string; days: { value: string; name: string; date: string }[] }>()
const model = defineModel<string>()
</script>

<template>
  <div role="group" :aria-label="label" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1">
    <button
      v-for="day in days"
      :key="day.value"
      type="button"
      :aria-pressed="model === day.value"
      class="grid min-h-14 min-w-18 shrink-0 place-content-center rounded-control border border-line bg-page px-3 text-center text-ink aria-pressed:border-maize aria-pressed:bg-maize aria-pressed:text-on-maize"
      @click="model = day.value"
    >
      <span class="text-help">{{ day.name }}</span>
      <b class="tabular-nums">{{ day.date }}</b>
    </button>
  </div>
</template>
