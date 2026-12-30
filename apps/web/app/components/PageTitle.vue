<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Titre d'une page, avec un retour quand on vient d'une liste.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { ArrowLeft } from '@lucide/vue'

const props = defineProps<{ title: string; back?: string; text?: string }>()
useHead({ title: () => props.title })
</script>

<template>
  <header class="flex flex-wrap items-end justify-between gap-x-2 gap-y-3">
    <div class="grid gap-1">
      <NuxtLink v-if="back" :to="back" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link no-underline"><ArrowLeft :size="20" aria-hidden="true" />Retour</NuxtLink>
      <h1 class="text-title font-bold">{{ title }}</h1>
      <p v-if="text" class="text-soft">{{ text }}</p>
    </div>
    <!-- Action principale de la page, à droite du titre -->
    <slot name="action" />
  </header>
</template>
