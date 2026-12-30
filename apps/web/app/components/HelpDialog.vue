<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: « Besoin d'aide » : une question, le délai annoncé, et où répondre.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { helpStore, useAction, useHelpShow } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice } from '@repas/ui'

/** Avec une commande, on sait déjà où répondre */
const props = defineProps<{ token?: string }>()
const open = ref(false)
const { data: help } = useHelpShow({ query: { enabled: open } })
const form = reactive({ message: '', contact: '' })
const sent = ref<number | null>(null)
watch(open, (now) => { if (now) { form.message = ''; sent.value = null; send.error.value = null } })
const send = useAction(async () => {
  const { answer_hours } = await helpStore({ message: form.message, ...(props.token ? { tracking_token: props.token } : { contact: form.contact }) })
  sent.value = answer_hours
})
</script>

<template>
  <UiDialog v-model:open="open" title="Besoin d’aide" :text="help && sent === null ? `Nous répondons sous ${help.answer_hours} h.` : undefined" sheet>
    <template #trigger><slot><UiButton variant="quiet">Besoin d’aide</UiButton></slot></template>
    <template v-if="sent !== null"><UiNotice tone="ok">Message reçu. Réponse sous {{ sent }} h, par email ou SMS.</UiNotice><UiButton block @click="open = false">Fermer</UiButton></template>
    <form v-else class="grid gap-4" @submit.prevent="send.run()">
      <UiInput v-model="form.message" label="Votre question" multiline :maxlength="1000" :error="send.field('message')" />
      <fieldset v-if="!token" class="grid gap-1.5"><legend class="mb-1.5 font-semibold">Où vous répondre ?</legend><ContactField v-model="form.contact" :error="send.field('contact')" /></fieldset>
      <UiNotice v-if="send.message.value && !send.field('contact')" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="send.pending.value" :disabled="form.message.trim().length < 5 || (!token && !form.contact.trim())">Envoyer</UiButton>
    </form>
  </UiDialog>
</template>
