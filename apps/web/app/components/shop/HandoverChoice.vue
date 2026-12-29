<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Comment le client reçoit son plat : livraison, retrait, ou les deux.
-->
<script setup lang="ts">
import { UiButton, UiChoice, UiNotice } from '@repas/ui'

defineProps<{ field: (name: string) => string | null }>()
const pickup = defineModel<boolean>('pickup', { required: true })
const delivery = defineModel<boolean>('delivery', { required: true })
</script>

<template>
  <div>
    <UiChoice v-model="delivery" label="Je livre" help="Le client paie la livraison selon la distance." />
    <UiChoice v-model="pickup" label="Le client vient chercher" help="Il reçoit votre adresse après avoir payé." />
  </div>
  <UiNotice v-if="field('allows_pickup')" tone="error">{{ field('allows_pickup') }}</UiNotice>
  <template v-if="field('allows_delivery')"><UiNotice tone="error">{{ field('allows_delivery') }}</UiNotice><UiButton href="/ma-boutique/fiche" variant="secondary">Compléter ma boutique</UiButton></template>
</template>
