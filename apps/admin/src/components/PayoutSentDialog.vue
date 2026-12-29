<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: « C'est envoyé » : d'où est parti l'argent, sa référence, son vrai coût et sa preuve.
-->
<script setup lang="ts">
import { teamPayoutsSent, teamProofsStore, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiMoneyInput, UiNotice, UiPhotoPicker, UiSegmented, money, readablePhone, showToast } from '@repas/ui'
import { reactive, ref } from 'vue'
import type { Payout } from '../payouts'

const props = defineProps<{ kind: 'withdrawals' | 'refunds'; payout: Payout; refresh: () => Promise<unknown> }>()
const emit = defineEmits<{ close: [] }>()
const form = reactive({ paid_from: 'own_funds' as 'own_funds' | 'aggregator', sent_reference: '', proof_file_id: null as string | null, send_cost: null as number | null })
const sending = ref(false)
const save = useAction(async () => {
  await teamPayoutsSent(props.kind, props.payout.id, { ...form, proof_file_id: form.proof_file_id ?? '', send_cost: form.send_cost ?? 0 })
  await props.refresh()
  showToast({ text: 'Envoi enregistré. La personne est prévenue.' })
  emit('close')
})
</script>

<template>
  <UiDialog :open="true" title="C’est envoyé" @update:open="emit('close')">
    <form class="grid gap-4" @submit.prevent="save.run()">
      <p><b>{{ money(payout.amount) }}</b> à {{ payout.holder }}, {{ payout.phone ? readablePhone(payout.phone) : '' }}</p>
      <div class="grid gap-1"><p class="font-semibold">L’argent est parti de</p><UiSegmented v-model="form.paid_from" label="L’argent est parti de" :options="[{ value: 'own_funds', label: 'Nos fonds' }, { value: 'aggregator', label: 'FedaPay' }]" /></div>
      <UiInput v-model="form.sent_reference" label="Référence de l’envoi" :maxlength="80" :error="save.field('sent_reference')" />
      <UiMoneyInput v-model="form.send_cost" label="Coût de l’envoi pour nous" help="0 si rien n’a été pris." :error="save.field('send_cost')" />
      <UiPhotoPicker v-model="form.proof_file_id" v-model:sending="sending" label="Preuve" help="Capture ou photo du reçu." :send="(file: File) => teamProofsStore({ file })" :error="save.field('proof_file_id')" />
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value" :disabled="sending || !form.proof_file_id || form.sent_reference.trim().length < 3 || form.send_cost === null">Enregistrer</UiButton>
    </form>
  </UiDialog>
</template>
