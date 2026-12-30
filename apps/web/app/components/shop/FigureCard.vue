<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 13:54
  @ Description: Un chiffre utile de l'accueil vendeuse, qui mène à sa page.
-->
<script setup lang="ts">
import { UiCard } from '@repas/ui'
import type { Component } from 'vue'

defineProps<{ href: string; icon: Component; label: string; value: string }>()
</script>

<template>
  <UiCard :href class="h-full hover:border-link lg:p-5">
    <span class="flex items-center gap-2 text-soft"><component :is="icon" :size="20" class="shrink-0 text-link" aria-hidden="true" />{{ label }}</span>
    <b class="block text-title tabular-nums">{{ value }}</b>
  </UiCard>
</template>
