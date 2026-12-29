<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Remboursements des clients, à envoyer à la main.
-->
<script setup lang="ts">
import { useTeamRefundsIndex } from '@repas/contracts'
import { computed } from 'vue'
import PayoutTable from '../components/PayoutTable.vue'
import QueryState from '../components/QueryState.vue'
import { fromRefund } from '../payouts'

const { data, isPending, error, refetch } = useTeamRefundsIndex()
const rows = computed(() => data.value?.data.map(fromRefund) ?? [])
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!rows.length" empty-text="Aucun remboursement" @retry="refetch()"><PayoutTable kind="refunds" caption="Remboursements" :rows :refresh="refetch" /></QueryState>
</template>
