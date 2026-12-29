<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Réclamations : les deux versions, l'historique, puis la décision avec sa raison.
-->
<script setup lang="ts">
import { useTeamClaimsIndex, type TeamClaimsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiPill, UiTable, money, type Column } from '@repas/ui'
import { ref } from 'vue'
import { CLAIM_STATES, CLAIM_TYPES } from '../claims'
import ClaimDialog from '../components/ClaimDialog.vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'

type Claim = TeamClaimsIndex200DataItem
const { data, isPending, error, refetch } = useTeamClaimsIndex()
const chosen = ref<Claim | null>(null)
const COLUMNS: Column<Claim>[] = [
  { key: 'reference', label: 'Commande' }, { key: 'type', label: 'Problème', value: (row) => CLAIM_TYPES[row.type] }, { key: 'shop', label: 'Boutique', value: (row) => row.shop_name }, { key: 'name', label: 'Client', value: (row) => row.name },
  { key: 'total', label: 'Payé', end: true, value: (row) => money(row.total) }, { key: 'at', label: 'Signalé', value: (row) => fullDate(row.created_at) }, { key: 'status', label: 'État' },
]
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Aucune réclamation" @retry="refetch()">
    <UiTable caption="Réclamations" :columns="COLUMNS" :rows="data?.data ?? []">
      <template #reference="{ row }"><UiButton variant="quiet" @click="chosen = row">{{ row.reference }}</UiButton></template>
      <template #status="{ row }"><UiPill :tone="CLAIM_STATES[row.status].tone">{{ CLAIM_STATES[row.status].label }}</UiPill></template>
    </UiTable>
  </QueryState>
  <ClaimDialog v-if="chosen" :claim="chosen" :refresh="refetch" @close="chosen = null" />
</template>
