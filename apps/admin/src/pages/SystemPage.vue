<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:38
  @ Description: État technique : horloge, envois, paiements, sauvegardes, place sur le disque.
-->
<script setup lang="ts">
import { useTeamSystemIndex } from '@repas/contracts'
import { UiCard, UiPill } from '@repas/ui'
import QueryState from '../components/QueryState.vue'

const { data, isPending, error, refetch } = useTeamSystemIndex({ query: { refetchInterval: 60_000 } })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <ul class="grid gap-3 lg:max-w-200">
      <li v-for="line in data?.data" :key="line.key"><UiCard class="flex items-center justify-between gap-3"><span><b>{{ line.label }}</b><span class="block text-help text-soft">{{ line.detail }}</span></span><UiPill :tone="line.is_ok ? 'ok' : 'error'">{{ line.is_ok ? 'Bon' : 'Problème' }}</UiPill></UiCard></li>
    </ul>
  </QueryState>
</template>
