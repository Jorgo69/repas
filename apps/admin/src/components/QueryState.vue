<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Montre le chargement ou l'erreur d'une liste, puis son contenu.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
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
