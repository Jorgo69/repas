<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Laisser son email pour une seule raison, dite clairement. Sert à suivre une boutique et à attendre un plat.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice } from '@repas/ui'
import { Bell } from '@lucide/vue'

const props = defineProps<{ title: string; text: string; button: string; label?: string; action: string; done: string; submit: (email: string) => Promise<unknown> }>()
const open = ref(false)
const sent = ref(false)
const email = useReaderEmail()
watch(open, (now) => { if (now) { sent.value = false; send.error.value = null } })
const send = useAction(async () => { await props.submit(email.value.trim()); sent.value = true })
</script>

<template>
  <UiDialog v-model:open="open" :title :text="sent ? undefined : text" sheet>
    <template #trigger><UiButton variant="secondary" block :label><Bell :size="20" aria-hidden="true" />{{ button }}</UiButton></template>
    <template v-if="sent"><UiNotice tone="ok">{{ done }}</UiNotice><UiButton block @click="open = false">Fermer</UiButton></template>
    <form v-else class="grid gap-4" @submit.prevent="send.run()">
      <UiInput v-model="email" label="Votre email" type="email" autocomplete="email" :maxlength="120" :error="send.field('email')" />
      <UiNotice v-if="send.message.value && !send.field('email')" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="send.pending.value" :disabled="!email.trim()">{{ action }}</UiButton>
    </form>
  </UiDialog>
</template>
