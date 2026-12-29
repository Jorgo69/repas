<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Total à cuisiner : le nombre d'abord, puis les choix, puis chaque mélange.
-->
<script setup lang="ts">
import { UiCard } from '@repas/ui'

const props = defineProps<{ orders: readonly { items: readonly CookedItem[] }[] }>()
const dishes = computed(() => toCook(props.orders))
</script>

<template>
  <UiCard v-for="dish in dishes" :key="dish.name" class="grid gap-3">
    <h2 class="text-title font-bold tabular-nums">{{ dish.quantity }} {{ dish.name }}</h2>
    <ul v-if="dish.mixes.length > 1 || dish.options.length" class="grid gap-1" aria-label="À préparer">
      <li v-for="mix in dish.mixes" :key="mix.text" class="flex gap-3 border-b border-line pb-1"><b class="w-8 text-right tabular-nums">{{ mix.quantity }}</b><span>{{ mix.text }}</span></li>
    </ul>
    <p v-if="dish.options.length" class="text-soft">À acheter : {{ dish.options.map((option) => `${option.quantity} ${option.name}`).join(', ') }}</p>
  </UiCard>
</template>
