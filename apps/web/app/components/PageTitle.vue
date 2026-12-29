<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Titre d'une page, avec un retour quand on vient d'une liste.
-->
<script setup lang="ts">
import { ArrowLeft } from '@lucide/vue'

const props = defineProps<{ title: string; back?: string; text?: string }>()
useHead({ title: () => props.title })
</script>

<template>
  <header class="grid gap-1">
    <NuxtLink v-if="back" :to="back" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link no-underline"><ArrowLeft :size="20" aria-hidden="true" />Retour</NuxtLink>
    <h1 class="text-title font-bold">{{ title }}</h1>
    <p v-if="text" class="text-soft">{{ text }}</p>
  </header>
</template>
