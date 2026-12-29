<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Caisse : ce que Wadu calcule face au solde réel, nos fonds avancés, et les écarts expliqués.
-->
<script setup lang="ts">
import { useTeamCashShow, type TeamCashShow200 } from '@repas/contracts'
import { UiButton, UiCard, UiEmpty, UiTable, money, type Column } from '@repas/ui'
import { computed, ref } from 'vue'
import CashDialog from '../components/CashDialog.vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'
import { hasRole } from '../session'

type Check = TeamCashShow200['checks'][number]
type Move = TeamCashShow200['moves'][number]
const { data, isPending, error, refetch } = useTeamCashShow()
const doing = ref<'check' | 'recover' | 'correct' | null>(null)
const parts = computed(() => (data.value ? [
  { label: 'Dû aux vendeuses', amount: data.value.now.shops }, { label: 'À rembourser', amount: data.value.now.refunds }, { label: 'Notre part, plats pas encore livrés', amount: data.value.now.ours_pending }, { label: 'Notre part', amount: data.value.now.ours }, { label: 'Nos fonds avancés, à récupérer', amount: data.value.now.advanced },
] : []))
const REASONS: Record<Move['reason'], string> = { payment: 'Paiement reçu', delivery: 'Livraison', withdrawal_requested: 'Retrait demandé', withdrawal_sent: 'Retrait envoyé', withdrawal_returned: 'Retrait rendu', refund_due: 'Paiement à rendre', refund_sent: 'Remboursement envoyé', own_funds_recovered: 'Nos fonds récupérés', correction: 'Correction' }
const CHECKS: Column<Check>[] = [
  { key: 'at', label: 'Le', value: (row) => fullDate(row.at) }, { key: 'expected', label: 'Calculé', end: true, value: (row) => money(row.expected) }, { key: 'real', label: 'Réel', end: true, value: (row) => money(row.real) }, { key: 'gap', label: 'Écart', end: true, value: (row) => money(row.real - row.expected) }, { key: 'staff', label: 'Par', value: (row) => row.staff }, { key: 'comment', label: 'Explication', value: (row) => row.comment },
]
const MOVES: Column<Move>[] = [
  { key: 'at', label: 'Le', value: (row) => fullDate(row.at) }, { key: 'reason', label: 'Quoi', value: (row) => REASONS[row.reason] }, { key: 'reference', label: 'Référence', value: (row) => row.reference ?? row.comment }, { key: 'amount', label: 'Chez FedaPay', end: true, value: (row) => money(row.aggregator) },
]
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="data">
      <UiCard class="grid gap-3 lg:max-w-150">
        <div><p class="text-soft">Doit être chez FedaPay</p><p class="text-[2rem] leading-tight font-bold tabular-nums">{{ money(data.now.aggregator) }}</p></div>
        <dl class="grid gap-1"><div v-for="part in parts" :key="part.label" class="flex justify-between gap-3"><dt>{{ part.label }}</dt><dd class="tabular-nums">{{ money(part.amount) }}</dd></div></dl>
        <div class="flex flex-wrap gap-2"><UiButton @click="doing = 'check'">Contrôler la caisse</UiButton><UiButton v-if="data.now.advanced > 0" variant="secondary" @click="doing = 'recover'">Nos fonds sont revenus</UiButton><UiButton v-if="hasRole()" variant="quiet" @click="doing = 'correct'">Corriger un écart</UiButton></div>
      </UiCard>
      <h2 class="text-sub font-bold">Derniers contrôles</h2>
      <UiEmpty v-if="!data.checks.length" title="Aucun contrôle" /><UiTable v-else caption="Contrôles de caisse" :columns="CHECKS" :rows="data.checks" />
      <h2 class="text-sub font-bold">Derniers mouvements</h2>
      <UiEmpty v-if="!data.moves.length" title="Aucun mouvement" /><UiTable v-else caption="Mouvements chez FedaPay" :columns="MOVES" :rows="data.moves" />
      <CashDialog v-if="doing" :doing :advanced="data.now.advanced" :refresh="refetch" @close="doing = null" />
    </template>
  </QueryState>
</template>
