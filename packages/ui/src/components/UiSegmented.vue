<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Choix entre deux ou trois vues voisines, comme « Samedi / Dimanche ».
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts" generic="T extends string">
import type { Component } from 'vue'

defineProps<{ label: string; options: { value: T; label: string; icon?: Component }[] }>()
const model = defineModel<T>()
</script>

<template>
  <div role="group" :aria-label="label" class="grid auto-cols-fr grid-flow-col rounded-control bg-block p-1">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      :aria-pressed="model === option.value"
      class="flex min-h-12 flex-col items-center justify-center rounded-[9px] px-2 sm:flex-row sm:gap-2 aria-pressed:bg-action aria-pressed:font-semibold aria-pressed:text-on-action"
      @click="model = option.value"
    >
      <component :is="option.icon" v-if="option.icon" :size="20" class="shrink-0" aria-hidden="true" />{{ option.label }}
    </button>
  </div>
</template>
