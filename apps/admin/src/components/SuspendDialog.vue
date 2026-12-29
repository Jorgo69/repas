<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Suspendre une boutique : ce que cela touche se lit avant de confirmer.
-->
<script setup lang="ts">
import { teamShopsSuspend, useAction, useTeamShopsImpact } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiNotice, money } from '@repas/ui'
import { ref } from 'vue'

const props = defineProps<{ shopId: string; name: string }>()
const emit = defineEmits<{ close: []; done: [] }>()
const { data: impact } = useTeamShopsImpact(props.shopId, { query: { staleTime: 0 } })
const reason = ref('')
const refund = ref(false)
const save = useAction(async () => {
  await teamShopsSuspend(props.shopId, { reason: reason.value, cancel_orders: refund.value })
  emit('done')
})
</script>

<template>
  <UiDialog :open="true" :title="`Suspendre ${name} ?`" @update:open="emit('close')">
    <form class="grid gap-4" @submit.prevent="save.run()">
      <p v-if="impact">{{ impact.open_sales }} vente(s) ouverte(s), {{ impact.orders }} commande(s) payée(s) pas encore remise(s), {{ money(impact.amount) }}.</p>
      <UiChoice v-if="impact?.orders" v-model="refund" type="switch" label="Annuler ces commandes et rembourser" help="Sinon, la vendeuse les livre comme prévu." />
      <UiInput v-model="reason" label="Raison" help="La vendeuse lira cette phrase." multiline :maxlength="200" :error="save.field('reason')" />
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" variant="danger" block :pending="save.pending.value" :disabled="reason.trim().length < 3 || !impact">Suspendre</UiButton>
    </form>
  </UiDialog>
</template>
