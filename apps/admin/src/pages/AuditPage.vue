<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Journal des actions sensibles, les plus récentes d'abord.
-->
<script setup lang="ts">
import { useTeamAuditLogsIndex } from '@repas/contracts'
import { UiButton, UiTable } from '@repas/ui'
import { computed, ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'

// Pile des pages déjà vues : permet de revenir en arrière
const pages = ref<(string | null)[]>([null])
const { data, isPending, error, refetch } = useTeamAuditLogsIndex(computed(() => ({ after: pages.value.at(-1) ?? undefined })))
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" @retry="refetch()">
    <UiTable caption="Journal" :rows="data?.data ?? []" :columns="[{ key: 'at', label: 'Quand', value: (r) => fullDate(r.at) }, { key: 'by', label: 'Qui', value: (r) => r.by ?? 'Système' }, { key: 'action', label: 'Action', value: (r) => r.action }, { key: 'details', label: 'Détails', value: (r) => r.details }]" />
    <div class="flex gap-3"><UiButton variant="secondary" :disabled="pages.length === 1" @click="pages.pop()">Plus récent</UiButton><UiButton variant="secondary" :disabled="!data?.next" @click="pages.push(data!.next)">Plus ancien</UiButton></div>
  </QueryState>
</template>
