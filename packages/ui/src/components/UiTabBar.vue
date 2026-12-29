<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Onglets du bas de l'écran. La page ouverte est marquée par un trait, pas seulement par une couleur.
-->
<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ label: string; tabs: { href: string; label: string; icon: Component; badge?: number }[]; current: string }>()
const emit = defineEmits<{ go: [href: string, event: MouseEvent] }>()
</script>

<template>
  <nav :aria-label="label" class="grid auto-cols-fr grid-flow-col border-t border-line bg-page">
    <a
      v-for="tab in tabs"
      :key="tab.href"
      :href="tab.href"
      :aria-current="tab.href === current ? 'page' : undefined"
      class="relative grid min-h-15 content-center justify-items-center gap-0.5 border-t-3 border-transparent text-help text-soft no-underline aria-[current=page]:border-link aria-[current=page]:font-bold aria-[current=page]:text-link"
      @click="emit('go', tab.href, $event)"
    >
      <component :is="tab.icon" :size="22" aria-hidden="true" />
      {{ tab.label }}
      <span v-if="tab.badge" class="absolute top-1.5 left-[calc(50%+8px)] min-w-5 rounded-full bg-maize px-1 text-center text-help leading-5 font-bold text-on-maize">{{ tab.badge }}</span>
    </a>
  </nav>
</template>
