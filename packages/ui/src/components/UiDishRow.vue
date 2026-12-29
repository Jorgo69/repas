<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Un plat dans une liste : photo, nom, vendeuse, ce qu'il reste et le prix.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
-->
<script setup lang="ts">
import { money } from '../money.ts'
import UiPhoto, { type PhotoUrls } from './UiPhoto.vue'
import UiPill from './UiPill.vue'

defineProps<{ name: string; price: number; photo?: PhotoUrls | null; details?: string; left?: number | null; href?: string }>()
</script>

<template>
  <component :is="href ? 'a' : 'div'" :href class="grid min-h-24 grid-cols-[72px_1fr_auto] items-center gap-3 rounded-card border border-line bg-page p-3 text-ink no-underline">
    <span class="size-18 overflow-hidden rounded-control" :class="left === 0 && 'opacity-50'"><UiPhoto :photo alt="" sizes="72px" /></span>
    <span class="grid gap-0.5">
      <span class="font-semibold" :class="left === 0 && 'text-soft'">{{ name }}</span>
      <span v-if="details" class="text-help text-soft">{{ details }}</span>
      <!-- La quantité n'est montrée que lorsqu'elle devient utile à la décision -->
      <span v-if="left && left <= 10" class="text-help font-semibold">Il en reste {{ left }}</span>
    </span>
    <UiPill v-if="left === 0">Épuisé</UiPill>
    <span v-else class="font-bold tabular-nums">{{ money(price) }}</span>
  </component>
</template>
