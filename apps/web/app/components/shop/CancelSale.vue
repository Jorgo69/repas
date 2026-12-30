<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Annuler une vente : clients touchés et somme rendue se lisent avant de confirmer.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesCancel, useAction, useMyShopSalesImpact } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice, money } from '@repas/ui'
import { X } from '@lucide/vue'

const props = defineProps<{ saleId: string; refresh: () => Promise<unknown> }>()
const open = ref(false)
const reason = ref('')
const { data: impact } = useMyShopSalesImpact(props.saleId, { query: { enabled: open, staleTime: 0 } })
const cancel = useAction(async () => { await myShopSalesCancel(props.saleId, { reason: reason.value }); await props.refresh(); open.value = false })
</script>

<template>
  <UiDialog v-model:open="open" title="Annuler cette vente ?" text="Elle ne se rouvre pas. Pour souffler un peu, arrêtez plutôt les commandes.">
    <template #trigger><UiButton variant="quiet" block><X :size="20" aria-hidden="true" />Annuler cette vente</UiButton></template>
    <template v-if="impact?.orders">
      <UiNotice tone="error">{{ impact.orders }} commande{{ impact.orders > 1 ? 's' : '' }} à rembourser, {{ money(impact.amount) }}. Les frais de paiement sont pour vous.</UiNotice>
      <p v-if="impact.is_soon">La remise est dans moins de 24 h : vos clients comptent sur vous. Une autre date suffit peut-être.</p>
    </template>
    <UiInput v-model="reason" label="Raison, lue par vos clients" multiline :maxlength="200" :error="cancel.field('reason') ?? cancel.message.value" />
    <UiButton variant="danger" block :pending="cancel.pending.value" :disabled="reason.trim().length < 3 || !impact" @click="cancel.run()">Annuler la vente</UiButton>
  </UiDialog>
</template>
