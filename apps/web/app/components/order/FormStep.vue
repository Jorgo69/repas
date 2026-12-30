<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 11:10
  @ Description: Une étape de la commande : icône, titre, et « Fait » dès qu'elle est remplie. On sait toujours ce qui reste.
-->
<script setup lang="ts">
import { UiCard, UiPill } from '@repas/ui'
import { Check } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{ icon: Component; title: string; done?: boolean }>()
</script>

<template>
  <section class="scroll-mt-24">
    <UiCard class="grid gap-3 lg:p-5">
      <div class="flex items-center justify-between gap-3"><IconTitle :icon>{{ title }}</IconTitle><UiPill v-if="done" tone="ok"><Check :size="15" aria-hidden="true" />Fait</UiPill></div>
      <slot />
    </UiCard>
  </section>
</template>
