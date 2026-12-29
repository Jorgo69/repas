<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Montre le chargement ou l'erreur d'une liste, puis son contenu.
-->
<script setup lang="ts">
import { errorMessage } from '@repas/contracts'
import { UiButton, UiEmpty, UiSkeleton } from '@repas/ui'
import { CircleAlert } from '@lucide/vue'

defineProps<{ pending: boolean; error: unknown; empty?: boolean; emptyText?: string }>()
const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <UiSkeleton v-if="pending" />
  <UiEmpty v-else-if="error" title="La page n'a pas pu s'ouvrir" :text="errorMessage(error)" :icon="CircleAlert"><UiButton variant="secondary" @click="emit('retry')">Réessayer</UiButton></UiEmpty>
  <UiEmpty v-else-if="empty" :title="emptyText ?? 'Rien ici pour le moment'" />
  <slot v-else />
</template>
