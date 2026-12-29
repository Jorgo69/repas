<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Argent à envoyer : prendre, envoyer hors de Wadu, puis écrire la preuve. Sert aux retraits et aux remboursements.
-->
<script setup lang="ts">
import { teamPayoutsFailed, teamPayoutsTake, useAction } from '@repas/contracts'
import { UiButton, UiNotice, UiPill, UiTable, money, readablePhone, type Column } from '@repas/ui'
import { ref } from 'vue'
import { fullDate } from '../dates'
import type { Payout } from '../payouts'
import PayoutSentDialog from './PayoutSentDialog.vue'
import ReasonDialog from './ReasonDialog.vue'

const props = defineProps<{ kind: 'withdrawals' | 'refunds'; caption: string; rows: Payout[]; refresh: () => Promise<unknown> }>()
const sending = ref<Payout | null>(null)
const failing = ref<Payout | null>(null)
const COLUMNS: Column<Payout>[] = [
  { key: 'who', label: 'Pour' }, { key: 'amount', label: 'À envoyer', end: true }, { key: 'to', label: 'Numéro' }, { key: 'since', label: 'Depuis', value: (row) => fullDate(row.created_at) }, { key: 'status', label: 'État' }, { key: 'actions', label: 'Actions' },
]
const take = useAction(async (row: Payout) => {
  // Même refusé, on relit : une autre personne vient peut-être de la prendre
  await teamPayoutsTake(props.kind, row.id).finally(() => props.refresh())
})
/** Envoi impossible : la raison part, puis la liste se relit. */
async function fail(reason: string): Promise<void> {
  await teamPayoutsFailed(props.kind, failing.value!.id, { reason })
  await props.refresh()
}
</script>

<template>
  <UiNotice v-if="take.message.value" tone="error">{{ take.message.value }}</UiNotice>
  <UiTable :caption :columns="COLUMNS" :rows>
    <template #who="{ row }"><b>{{ row.name }}</b><span class="block text-help text-soft">{{ row.detail }}</span></template>
    <template #amount="{ row }"><b>{{ money(row.amount) }}</b></template>
    <template #to="{ row }">{{ row.phone ? readablePhone(row.phone) : `•• ${row.last4}` }}<span class="block text-help text-soft">{{ row.holder }}</span></template>
    <template #status="{ row }"><UiPill v-if="row.status === 'cancelled'" tone="neutral">Annulé</UiPill><UiPill v-else :state="row.status" /><span v-if="row.note" class="block text-help text-soft">{{ row.note }}</span></template>
    <template #actions="{ row }">
      <UiButton v-if="['requested', 'to_do', 'to_retry'].includes(row.status)" variant="secondary" :label="`Je m’en occupe : ${row.reference}`" :pending="take.pending.value" @click="take.run(row)">Je m’en occupe</UiButton>
      <span v-else-if="row.is_mine" class="flex flex-wrap gap-2"><UiButton @click="sending = row">C’est envoyé</UiButton><UiButton variant="quiet" @click="failing = row">Impossible</UiButton></span>
      <span v-else-if="row.status === 'taken'" class="text-soft">Pris par un collègue</span>
    </template>
  </UiTable>
  <PayoutSentDialog v-if="sending" :kind :payout="sending" :refresh @close="sending = null" />
  <ReasonDialog :open="Boolean(failing)" title="Envoi impossible" action="Confirmer" :help="kind === 'withdrawals' ? 'La vendeuse lira cette phrase.' : 'Pour la personne qui reprendra l’envoi.'" :examples="['Le numéro est bloqué.', 'Le numéro n’a pas de compte Mobile Money.', 'Le nom ne correspond pas.']" :submit="fail" @update:open="failing = null" />
</template>
