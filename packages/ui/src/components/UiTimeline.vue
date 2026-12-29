<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Suite des étapes d'une commande : faites, puis à venir.
-->
<script setup lang="ts">
import { Check, Circle } from '@lucide/vue'

defineProps<{ steps: { label: string; done: boolean; when?: string }[] }>()
</script>

<template>
  <ol class="grid gap-3">
    <li v-for="step in steps" :key="step.label" class="flex items-center gap-2.5" :class="step.done ? 'font-semibold' : 'text-soft'">
      <component :is="step.done ? Check : Circle" :size="20" :class="step.done && 'text-ok'" aria-hidden="true" />
      <span class="grow">{{ step.label }}<span class="sr-only">{{ step.done ? ', fait' : ', à venir' }}</span></span>
      <span v-if="step.when" class="text-help font-normal text-soft">{{ step.when }}</span>
    </li>
  </ol>
</template>
