<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 11:10
  @ Description: Une étape de la commande : icône, titre, et « Fait » dès qu'elle est remplie. On sait toujours ce qui reste.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 15:08
-->
<script setup lang="ts">
import { UiCard, UiPill } from '@repas/ui'
import { Check, CircleAlert } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{ icon: Component; title: string; done?: boolean; /** Quelque chose manque ici, et la personne est déjà passée */ alarm?: boolean; error?: string | null }>()
</script>

<template>
  <section class="scroll-mt-24">
    <UiCard class="grid gap-3 lg:p-5" :class="(alarm || error) && 'border-error!'">
      <div class="flex items-center justify-between gap-3"><IconTitle :icon>{{ title }}</IconTitle><UiPill v-if="done" tone="ok"><Check :size="15" aria-hidden="true" />Fait</UiPill><UiPill v-else-if="alarm || error" tone="error"><CircleAlert :size="15" aria-hidden="true" />À remplir</UiPill><UiPill v-else class="bg-maize text-on-maize">Obligatoire</UiPill></div>
      <p v-if="error" role="alert" class="font-semibold text-error">{{ error }}</p>
      <slot />
    </UiCard>
  </section>
</template>
