<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:30
  @ Description: Un plat à découvrir : grande photo d'abord, puis nom, prix, vendeuse et date limite pour commander.
-->
<script setup lang="ts">
import { money } from '../money.ts'
import UiCard from './UiCard.vue'
import UiPhoto, { type PhotoUrls } from './UiPhoto.vue'
import UiPill from './UiPill.vue'

defineProps<{ name: string; price: number; photo?: PhotoUrls | null; details?: string; note?: string; left?: number | null; href: string; sizes?: string; eager?: boolean }>()
</script>

<template>
  <UiCard :href flush class="h-full">
    <!-- Hauteur fixée d'avance : la page ne saute pas quand la photo arrive -->
    <span class="block aspect-3/2 overflow-hidden bg-block" :class="left === 0 && 'opacity-50'"><UiPhoto :photo alt="" :sizes :eager /></span>
    <span class="grid gap-0.5 p-3.5">
      <span class="flex items-start justify-between gap-3 text-sub font-bold"><span>{{ name }}</span><span class="whitespace-nowrap tabular-nums">{{ money(price) }}</span></span>
      <span v-if="details" class="text-soft">{{ details }}</span>
      <UiPill v-if="left === 0" class="mt-1 w-fit">Épuisé</UiPill>
      <template v-else>
        <span v-if="note" class="text-help">{{ note }}</span>
        <!-- La quantité n'est montrée que lorsqu'elle devient utile à la décision -->
        <span v-if="left && left <= 10" class="text-help font-semibold">Il en reste {{ left }}</span>
      </template>
    </span>
  </UiCard>
</template>
