<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:42
  @ Description: Mots interdits : ajouter, changer l'effet, arrêter, et essayer un texte avant.
-->
<script setup lang="ts">
import { teamBlockedTermsStore, teamBlockedTermsTest, teamBlockedTermsUpdate, useAction, useTeamBlockedTermsIndex, type TeamBlockedTermsStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, UiSelect, UiTable, showToast } from '@repas/ui'
import { reactive, ref } from 'vue'
import QueryState from '../components/QueryState.vue'

type Level = TeamBlockedTermsStoreBody['level']
const LEVELS = [{ value: 'refuse', label: 'Refuser le texte' }, { value: 'hold', label: 'Faire vérifier' }, { value: 'note', label: 'Noter seulement' }]
const levelName = (level: string | null) => LEVELS.find(({ value }) => value === level)?.label
const { data, isPending, error, refetch } = useTeamBlockedTermsIndex()
const form = reactive({ term: '', language: '', level: 'refuse' })
const text = ref('')
const verdict = ref<string | null>(null)

const add = useAction(async () => {
  await teamBlockedTermsStore({ term: form.term, language: form.language || null, level: form.level as Level })
  await refetch()
  Object.assign(form, { term: '', language: '' })
  showToast({ text: 'Mot ajouté' })
})
const change = useAction(async (id: string, values: { level?: Level; is_active?: boolean }) => {
  await teamBlockedTermsUpdate(id, values)
  await refetch()
})
const tryText = useAction(async () => {
  const answer = await teamBlockedTermsTest({ text: text.value })
  verdict.value = answer.contact ? 'Refusé : contient un contact.' : (levelName(answer.level) ?? 'Accepté.')
})
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div class="grid gap-4 xl:grid-cols-2">
      <UiCard>
        <form class="grid gap-3" @submit.prevent="add.run()">
          <h2 class="text-sub font-bold">Ajouter un mot</h2>
          <UiInput v-model="form.term" label="Mot ou expression" :error="add.field('term')" />
          <UiInput v-model="form.language" label="Langue" optional placeholder="Fon, yoruba, français…" :error="add.field('language')" />
          <UiSelect v-model="form.level" label="Effet" :options="LEVELS" />
          <UiButton type="submit" :pending="add.pending.value">Ajouter</UiButton>
        </form>
      </UiCard>
      <UiCard>
        <form class="grid gap-3" @submit.prevent="tryText.run()">
          <h2 class="text-sub font-bold">Essayer un texte</h2>
          <UiInput v-model="text" label="Texte" multiline :error="tryText.field('text')" />
          <UiButton type="submit" variant="secondary" :pending="tryText.pending.value">Essayer</UiButton>
          <UiNotice v-if="verdict">{{ verdict }}</UiNotice>
        </form>
      </UiCard>
    </div>
    <UiNotice v-if="change.message.value" tone="error">{{ change.message.value }}</UiNotice>
    <UiTable v-if="data?.data.length" caption="Mots" :rows="data.data" :columns="[{ key: 'term', label: 'Mot', value: (r) => r.term }, { key: 'language', label: 'Langue', value: (r) => r.language ?? '' }, { key: 'level', label: 'Effet', value: (r) => (r.is_active ? levelName(r.level) : 'Arrêté') ?? '' }, { key: 'act', label: 'Action', end: true }]">
      <template #act="{ row }"><UiButton variant="quiet" :label="`${row.is_active ? 'Arrêter' : 'Remettre'} ${row.term}`" :action="() => change.run(row.id, { is_active: !row.is_active })">{{ row.is_active ? 'Arrêter' : 'Remettre' }}</UiButton></template>
    </UiTable>
  </QueryState>
</template>
