<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Suite des étapes d'une commande : faites, puis à venir.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { Check, Circle } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{ steps: { label: string; done: boolean; when?: string; icon?: Component }[] }>()
</script>

<template>
  <ol class="grid">
    <!-- Le trait relie une étape à la suivante : plein quand elle est atteinte -->
    <li v-for="(step, i) in steps" :key="step.label" class="relative flex min-h-9 items-center gap-3 pb-5 last:pb-0" :class="step.done ? 'font-semibold' : 'text-soft'">
      <span v-if="i < steps.length - 1" class="absolute top-9 bottom-0 left-[17px] w-0.5" :class="steps[i + 1]!.done ? 'bg-ok' : 'bg-line'" aria-hidden="true" />
      <span class="grid size-9 shrink-0 place-items-center rounded-full" :class="step.done ? 'bg-ok text-on-action' : 'border-[1.5px] border-edge bg-page'"><component :is="step.icon ?? (step.done ? Check : Circle)" :size="20" aria-hidden="true" /></span>
      <span class="grow">{{ step.label }}<span class="sr-only">{{ step.done ? ', fait' : ', à venir' }}</span></span>
      <span v-if="step.when" class="text-help font-normal text-soft">{{ step.when }}</span>
    </li>
  </ol>
</template>
