<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Relie une demande à l'API à son affichage : chargement, erreur ou contenu.
-->
<script setup lang="ts">
import { errorMessage } from '@repas/contracts'
import { UiLoad } from '@repas/ui'

defineProps<{ pending: boolean; error: unknown; empty?: boolean; emptyText?: string }>()
const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <UiLoad :pending :error="error ? errorMessage(error) : null" :empty :empty-text @retry="emit('retry')"><slot /></UiLoad>
</template>
