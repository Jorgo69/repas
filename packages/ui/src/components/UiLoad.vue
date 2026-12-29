<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Montre le chargement, l'erreur ou le vide d'une liste, puis son contenu.
-->
<script setup lang="ts">
import { CircleAlert } from '@lucide/vue'
import UiButton from './UiButton.vue'
import UiEmpty from './UiEmpty.vue'
import UiSkeleton from './UiSkeleton.vue'

defineProps<{ pending: boolean; error?: string | null; empty?: boolean; emptyText?: string }>()
const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <UiSkeleton v-if="pending" />
  <UiEmpty v-else-if="error" title="La page n'a pas pu s'ouvrir" :text="error" :icon="CircleAlert"><UiButton variant="secondary" @click="emit('retry')">Réessayer</UiButton></UiEmpty>
  <UiEmpty v-else-if="empty" :title="emptyText ?? 'Rien ici pour le moment'" />
  <slot v-else />
</template>
