<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Signaler une boutique, un plat ou un avis, sans compte.
-->
<script setup lang="ts">
import { reportsStore, useAction, type ReportsStoreBody } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'

const props = defineProps<{ type: ReportsStoreBody['type']; id: string; name: string }>()
const open = ref(false)
const reason = ref<ReportsStoreBody['reason'] | ''>('')
const comment = ref('')
const REASONS = [{ value: 'fake', label: 'C’est faux ou trompeur' }, { value: 'offensive', label: 'C’est choquant' }, { value: 'contact', label: 'Il y a un numéro ou un lien' }, { value: 'other', label: 'Autre chose' }]
const send = useAction(async () => {
  if (!reason.value) return
  await reportsStore({ type: props.type, id: props.id, reason: reason.value, comment: comment.value.trim() || undefined })
  open.value = false
  showToast({ text: 'Merci. Notre équipe regarde.' })
})
</script>

<template>
  <UiDialog v-model:open="open" :title="`Signaler ${name}`" sheet>
    <template #trigger><UiButton variant="quiet" :label="`Signaler ${name}`">{{ type === 'rating' ? 'Signaler' : `Signaler ${name}` }}</UiButton></template>
    <form class="grid gap-4" @submit.prevent="send.run()">
      <fieldset><legend class="sr-only">Raison</legend><UiChoice v-for="one in REASONS" :key="one.value" v-model="reason" type="radio" name="raison" :value="one.value" :label="one.label" /></fieldset>
      <UiInput v-model="comment" label="Un détail" optional multiline :maxlength="300" />
      <UiNotice v-if="send.message.value" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="send.pending.value" :disabled="!reason">Envoyer</UiButton>
    </form>
  </UiDialog>
</template>
