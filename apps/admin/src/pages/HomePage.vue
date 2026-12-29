<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: « À faire » : ce qui attend l'équipe. Le plus urgent en haut.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
-->
<script setup lang="ts">
import { useTeamTodo } from '@repas/contracts'
import { UiCard, UiEmpty, UiPill } from '@repas/ui'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'
import { member } from '../session'

// Relu chaque minute : la page reste souvent ouverte
const { data, isPending, error, refetch } = useTeamTodo({ query: { refetchInterval: 60_000 } })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" :title="`Rien n'attend, ${member?.name}`" />
    <ul v-else class="grid gap-3 lg:grid-cols-2">
      <li v-for="item in data.data" :key="item.key">
        <RouterLink :to="item.path" class="text-ink no-underline"><UiCard class="flex items-center justify-between gap-3"><span><b>{{ item.label }}</b><span v-if="item.oldest" class="block text-help text-soft">Le plus ancien : {{ fullDate(item.oldest) }}</span></span><UiPill tone="wait">{{ item.count }}</UiPill></UiCard></RouterLink>
      </li>
    </ul>
  </QueryState>
</template>
