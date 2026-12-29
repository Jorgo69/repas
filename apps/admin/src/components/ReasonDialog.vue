<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Demande la raison d'une décision, lue ensuite par la vendeuse.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 23:45
-->
<script setup lang="ts">
import { useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice } from '@repas/ui'
import { ref, watch } from 'vue'

const props = defineProps<{ title: string; action: string; help?: string; examples?: string[]; submit: (reason: string) => Promise<unknown> }>()
const open = defineModel<boolean>('open', { required: true })
const reason = ref('')
const send = useAction(async () => {
  await props.submit(reason.value)
  open.value = false
})
watch(open, (now) => {
  if (!now) return
  reason.value = ''
  send.error.value = null
})
</script>

<template>
  <UiDialog v-model:open="open" :title>
    <form class="grid gap-4" @submit.prevent="send.run()">
      <div v-if="examples" class="flex flex-wrap gap-2"><UiButton v-for="example in examples" :key="example" variant="secondary" @click="reason = example">{{ example }}</UiButton></div>
      <UiInput v-model="reason" label="Raison" :help="help ?? 'La vendeuse lira cette phrase.'" multiline :maxlength="200" :error="send.field('reason')" />
      <UiNotice v-if="send.message.value && !send.field('reason')" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" variant="danger" block :pending="send.pending.value" :disabled="reason.trim().length < 3">{{ action }}</UiButton>
    </form>
  </UiDialog>
</template>
