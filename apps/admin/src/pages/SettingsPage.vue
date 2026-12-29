<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Réglages du métier : valeur en vigueur, nouvelle valeur datée, historique.
-->
<script setup lang="ts">
import { teamSettingsStore, useAction, useTeamSettingsIndex, type TeamSettingsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'
import { computed, reactive, ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'

type Setting = TeamSettingsIndex200DataItem
const { data, isPending, error, refetch } = useTeamSettingsIndex()
const groups = computed(() => Object.entries(Object.groupBy(data.value?.data ?? [], (setting) => setting.group)))
const chosen = ref<Setting | null>(null)
const form = reactive({ value: '', from: '', reason: '' })

/** Une commission est gardée en points de base ; l'équipe lit et tape des pourcents. */
function shown(setting: Setting, value: string): string {
  return setting.unit === 'pb' ? `${(Number(value) / 100).toLocaleString('fr-FR')} %` : `${value} ${setting.unit}`.trim()
}

/** Ouvre la fenêtre avec la valeur actuelle. */
function edit(setting: Setting): void {
  save.error.value = null
  chosen.value = setting
  Object.assign(form, { value: setting.unit === 'pb' ? String(Number(setting.value) / 100) : setting.value, from: '', reason: '' })
}

const save = useAction(async () => {
  const setting = chosen.value!
  const value = setting.unit === 'pb' ? String(Math.round(Number(form.value.replace(',', '.')) * 100)) : form.value
  await teamSettingsStore({ key: setting.key, value, from: form.from ? new Date(form.from).toISOString() : null, reason: form.reason })
  await refetch()
  chosen.value = null
  showToast({ text: 'Réglage enregistré' })
})
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <p class="text-soft">Un changement vaut pour les prochaines commandes. Celles déjà payées gardent leurs règles.</p>
    <section v-for="[group, settings] in groups" :key="group" class="grid gap-2">
      <h2 class="text-sub font-bold">{{ group }}</h2>
      <UiCard flush>
        <div v-for="setting in settings" :key="setting.key" class="flex flex-wrap items-center gap-x-4 border-b border-line px-3.5 py-1.5 last:border-0">
          <span class="grow basis-60">{{ setting.label }}</span>
          <b class="tabular-nums">{{ shown(setting, setting.value) }}</b>
          <UiButton variant="quiet" :label="`Changer : ${setting.label}`" @click="edit(setting)">Changer</UiButton>
        </div>
      </UiCard>
    </section>
    <UiDialog :open="Boolean(chosen)" :title="chosen?.label ?? ''" @update:open="chosen = null">
      <form v-if="chosen" class="grid gap-4" @submit.prevent="save.run()">
        <UiInput v-model="form.value" label="Nouvelle valeur" :inputmode="chosen.type === 'number' ? 'decimal' : undefined" :error="save.field('value')"><template v-if="chosen.unit" #after>{{ chosen.unit === 'pb' ? '%' : chosen.unit }}</template></UiInput>
        <UiInput v-model="form.from" label="À partir du" type="datetime-local" optional help="Vide : tout de suite." :error="save.field('from')" />
        <UiInput v-model="form.reason" label="Raison" :error="save.field('reason')" />
        <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="save.pending.value">Enregistrer</UiButton>
        <ul v-if="chosen.history.length" class="grid gap-2 border-t border-line pt-3 text-help">
          <li v-for="version in chosen.history" :key="version.from"><b>{{ shown(chosen, version.value) }}</b>, {{ fullDate(version.from) }}, par {{ version.by ?? 'le système' }}<br /><span class="text-soft">{{ version.reason }}</span></li>
        </ul>
      </form>
    </UiDialog>
  </QueryState>
</template>
