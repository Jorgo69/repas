<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: « Je suis ici » : demande la position au téléphone. Un refus n'empêche rien.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { UiButton, UiNotice } from '@repas/ui'
import { LocateFixed } from '@lucide/vue'

export interface Position { latitude: number; longitude: number }
const position = defineModel<Position | null>({ required: true })
const locating = ref(false)
const refused = ref(false)

/** Lit la position, la plus juste possible. */
function locate(): void {
  locating.value = true
  refused.value = false
  navigator.geolocation.getCurrentPosition(({ coords }) => {
    position.value = { latitude: coords.latitude, longitude: coords.longitude }
    locating.value = false
  }, () => {
    refused.value = true
    locating.value = false
  }, { enableHighAccuracy: true, timeout: 15_000 })
}
// Un autre bouton de la page peut lancer la même demande
defineExpose({ locate })
</script>

<template>
  <UiButton variant="secondary" :pending="locating" @click="locate"><LocateFixed :size="20" aria-hidden="true" />{{ position ? 'Position enregistrée, refaire' : 'Je suis ici' }}</UiButton>
  <UiNotice v-if="refused" tone="wait">Position non reçue. Vous pouvez continuer sans elle.</UiNotice>
</template>
