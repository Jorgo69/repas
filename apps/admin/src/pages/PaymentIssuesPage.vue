<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Paiements à regarder : somme ou frais différents de ce qui était attendu.
-->
<script setup lang="ts">
import { teamPaymentIssuesResolve, useTeamPaymentIssuesIndex, type TeamPaymentIssuesIndex200DataItem } from '@repas/contracts'
import { UiButton, UiTable, money, type Column } from '@repas/ui'
import { ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import ReasonDialog from '../components/ReasonDialog.vue'
import { fullDate } from '../dates'

type Issue = TeamPaymentIssuesIndex200DataItem
const { data, isPending, error, refetch } = useTeamPaymentIssuesIndex()
const chosen = ref<Issue | null>(null)
const WORDS: Record<Issue['issue'], string> = { late: 'Payé trop tard', double: 'Payé deux fois', amount: 'Somme différente', fees: 'Frais différents' }
const COLUMNS: Column<Issue>[] = [
  { key: 'order', label: 'Commande', value: (row) => row.order_reference }, { key: 'issue', label: 'Problème', value: (row) => WORDS[row.issue] }, { key: 'expected', label: 'Attendu', end: true, value: (row) => money(row.expected) },
  { key: 'debited', label: 'Débité', end: true, value: (row) => money(row.debited) }, { key: 'fee', label: 'Frais pris', end: true, value: (row) => money(row.fee) }, { key: 'reference', label: 'Chez FedaPay', value: (row) => row.provider_reference ?? row.reference }, { key: 'at', label: 'Reçu', value: (row) => fullDate(row.at) }, { key: 'actions', label: 'Actions' },
]
/** Garde l'explication, puis relit la liste. */
async function resolve(reason: string): Promise<void> {
  await teamPaymentIssuesResolve(chosen.value!.id, { reason })
  await refetch()
}
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Tous les paiements sont justes" @retry="refetch()">
    <UiTable caption="Paiements à regarder" :columns="COLUMNS" :rows="data?.data ?? []"><template #actions="{ row }"><UiButton variant="secondary" :label="`C’est vu : ${row.order_reference}`" @click="chosen = row">C’est vu</UiButton></template></UiTable>
  </QueryState>
  <ReasonDialog :open="Boolean(chosen)" title="Que s’est-il passé ?" action="Enregistrer" help="Reste dans le journal." :examples="['Vu avec FedaPay.', 'Le tarif a changé.']" :submit="resolve" @update:open="chosen = null" />
</template>
