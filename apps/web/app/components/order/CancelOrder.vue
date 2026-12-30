<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Annuler sa commande : la somme rendue se lit avant de confirmer.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { trackingCancel, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiNotice, money } from '@repas/ui'
import { X } from '@lucide/vue'

const props = defineProps<{ token: string; refund: number | null; fee: number; refresh: () => Promise<unknown> }>()
const open = ref(false)
const cancel = useAction(async () => { await trackingCancel(props.token); await props.refresh(); open.value = false })
</script>

<template>
  <UiDialog v-model:open="open" title="Annuler cette commande ?" sheet>
    <template #trigger><UiButton variant="quiet" block><X :size="20" aria-hidden="true" />Annuler ma commande</UiButton></template>
    <p v-if="refund !== null">Nous vous rendons <b>{{ money(refund) }}</b> sur le numéro de la commande. Les frais de paiement, {{ money(fee) }}, ne sont pas rendus.</p>
    <p v-else>Vos plats ne seront plus gardés.</p>
    <UiNotice v-if="cancel.message.value" tone="error">{{ cancel.message.value }}</UiNotice>
    <UiButton variant="danger" block :pending="cancel.pending.value" @click="cancel.run()">Annuler ma commande</UiButton>
    <UiButton variant="secondary" block @click="open = false">La garder</UiButton>
  </UiDialog>
</template>
