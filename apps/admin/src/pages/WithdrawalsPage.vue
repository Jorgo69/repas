<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Retraits des vendeuses, à envoyer à la main.
-->
<script setup lang="ts">
import { useTeamWithdrawalsIndex } from '@repas/contracts'
import { computed } from 'vue'
import PayoutTable from '../components/PayoutTable.vue'
import QueryState from '../components/QueryState.vue'
import { fromWithdrawal } from '../payouts'

const { data, isPending, error, refetch } = useTeamWithdrawalsIndex()
const rows = computed(() => data.value?.data.map(fromWithdrawal) ?? [])
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!rows.length" empty-text="Aucun retrait demandé" @retry="refetch()"><PayoutTable kind="withdrawals" caption="Retraits" :rows :refresh="refetch" /></QueryState>
</template>
