<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Affiche la notification du moment. À placer une seule fois, à la racine du site.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { currentToast, hideToast } from '../toast.ts'
import UiButton from './UiButton.vue'

/** Lance l'action proposée puis ferme la notification. */
function act(): void {
  const action = currentToast.value?.action
  hideToast()
  action?.()
}
</script>

<template>
  <!-- La zone existe toujours : un lecteur d'écran n'annonce que ce qui y apparaît -->
  <div role="status" class="pointer-events-none fixed inset-x-4 bottom-36 z-50 lg:bottom-8 mx-auto max-w-95">
    <div v-if="currentToast" class="pointer-events-auto flex items-center justify-between gap-2 rounded-control bg-ink py-1 pr-1 pl-4 text-page">
      <span class="py-2.5">{{ currentToast.text }}</span>
      <UiButton v-if="currentToast.action" variant="quiet" class="text-page underline hover:bg-transparent" @click="act">{{ currentToast.actionLabel }}</UiButton>
    </div>
  </div>
</template>
