<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Demandes d'aide : les plus en retard en haut, une réponse chacune.
-->
<script setup lang="ts">
import { teamHelpAnswer, useAction, useTeamHelpIndex, type TeamHelpIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiInput, UiPill } from '@repas/ui'
import { ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'

const { data, isPending, error, refetch } = useTeamHelpIndex()
const chosen = ref<TeamHelpIndex200DataItem | null>(null)
const text = ref('')
const save = useAction(async () => {
  await teamHelpAnswer(chosen.value!.id, { answer: text.value })
  await refetch()
  chosen.value = null
  text.value = ''
})
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Aucune demande" @retry="refetch()">
    <ul class="grid gap-3 lg:max-w-200">
      <li v-for="row in data?.data" :key="row.id">
        <UiCard class="grid gap-2">
          <p class="flex flex-wrap items-center gap-2"><b>{{ row.contact }}</b><span v-if="row.order_reference" class="text-soft">{{ row.order_reference }}</span><UiPill v-if="row.answered_at" tone="ok">Répondu</UiPill><UiPill v-else :tone="row.is_late ? 'error' : 'wait'">{{ row.is_late ? 'En retard' : 'À répondre' }}</UiPill></p>
          <p>{{ row.message }}</p>
          <p v-if="row.answer" class="text-soft">Réponse : {{ row.answer }}</p>
          <template v-else><p class="text-help text-soft">Promis avant le {{ fullDate(row.answer_before) }}</p><UiButton class="w-fit" :label="`Répondre à ${row.contact}`" @click="chosen = row">Répondre</UiButton></template>
        </UiCard>
      </li>
    </ul>
  </QueryState>
  <UiDialog :open="Boolean(chosen)" title="Répondre" :text="chosen?.message" @update:open="chosen = null">
    <form class="grid gap-4" @submit.prevent="save.run()"><UiInput v-model="text" :label="`Réponse, envoyée à ${chosen?.contact}`" multiline :maxlength="1000" :error="save.field('answer') ?? save.message.value" /><UiButton type="submit" block :pending="save.pending.value" :disabled="text.trim().length < 3">Envoyer</UiButton></form>
  </UiDialog>
</template>
