<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:53
  @ Description: Page d'erreur : dit ce qui se passe et comment repartir.
-->
<script setup lang="ts">
import { UiButton, UiEmpty } from '@repas/ui'
import type { NuxtError } from '#app'

const { error } = defineProps<{ error: NuxtError }>()
const isMissing = computed(() => error.statusCode === 404)
const title = computed(() => (isMissing.value ? 'Cette page n’existe pas ou plus' : error.statusCode === 429 ? 'Trop d’essais. Attendez une minute.' : 'Une erreur est survenue chez nous'))
useHead({ title: () => title.value })
</script>

<template>
  <NuxtLayout>
    <UiEmpty :title>
      <UiButton v-if="isMissing" label="Voir les plats" @click="clearError({ redirect: '/' })" />
      <UiButton v-else label="Réessayer" @click="reloadNuxtApp()" />
    </UiEmpty>
  </NuxtLayout>
</template>
