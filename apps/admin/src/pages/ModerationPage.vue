<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:42
  @ Description: Photos, textes et personnes à vérifier : le plus grave d'abord, une décision par carte.
-->
<script setup lang="ts">
import { teamModerationDecide, useAction, useTeamModerationIndex, type TeamModerationIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiInput, UiNotice, UiPill, showToast } from '@repas/ui'
import { ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import { fullDate } from '../dates'

type Item = TeamModerationIndex200DataItem
const SIGNALS: Record<string, string> = { nudity: 'Nudité possible', contact: 'Coordonnées possibles', contact_attempts: 'Essaie de donner ses coordonnées', duplicate: 'Photo déjà vue ailleurs', reported: 'Signalé', word: 'Mot à vérifier', word_noted: 'Mot noté', analysis_failed: 'Analyse en panne' }
const TYPES: Record<string, string> = { shop: 'Boutique', dish: 'Plat', file: 'Photo', rating: 'Avis', person: 'Personne' }
const REASONS: Record<string, string> = { contact: 'Coordonnées', fake: 'Faux', offensive: 'Choquant', other: 'Autre' }

const { data, isPending, error, refetch } = useTeamModerationIndex()
const removing = ref<Item | null>(null)
const reason = ref('')

const decide = useAction(async (item: Item, decision: 'accept' | 'remove') => {
  await teamModerationDecide(item.id, { decision, reason: decision === 'remove' ? reason.value : null })
  await refetch()
  removing.value = null
  showToast({ text: decision === 'accept' ? 'Accepté' : 'Retiré' })
})

/** Ouvre la fenêtre du retrait : la raison est obligatoire. */
function askReason(item: Item): void {
  reason.value = ''
  decide.error.value = null
  removing.value = item
}
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Rien à vérifier" @retry="refetch()">
    <p class="text-soft">{{ data?.total }} en attente</p>
    <UiNotice v-if="decide.message.value && !removing" tone="error">{{ decide.message.value }}</UiNotice>
    <ul class="grid gap-4 xl:grid-cols-2">
      <li v-for="item in data?.data" :key="item.id">
        <UiCard class="grid h-full gap-3" :aria-label="item.title">
          <a v-if="item.photo" :href="item.photo" target="_blank" rel="noreferrer"><img :src="item.photo" :alt="`${item.title}, à vérifier`" class="max-h-80 w-full rounded-control bg-block object-contain" /></a>
          <div class="flex flex-wrap gap-2"><UiPill>{{ TYPES[item.type] }}</UiPill><UiPill v-for="signal in item.signals" :key="signal" tone="wait">{{ SIGNALS[signal] ?? signal }}</UiPill></div>
          <div><b>{{ item.title }}</b><p v-if="item.text" class="whitespace-pre-line">{{ item.text }}</p><p class="text-help text-soft">{{ fullDate(item.at) }}</p></div>
          <ul v-if="item.reports.length" class="text-help"><li v-for="(report, i) in item.reports" :key="i">{{ REASONS[report.reason] }}<template v-if="report.comment"> : {{ report.comment }}</template></li></ul>
          <div class="mt-auto flex flex-wrap gap-3">
            <UiButton :action="() => decide.run(item, 'accept')">{{ item.type === 'person' ? 'Vu' : 'Accepter' }}</UiButton>
            <UiButton v-if="item.type !== 'person'" variant="danger" @click="askReason(item)">Retirer</UiButton>
          </div>
        </UiCard>
      </li>
    </ul>
    <UiDialog :open="Boolean(removing)" :title="`Retirer : ${removing?.title ?? ''}`" @update:open="removing = null">
      <form v-if="removing" class="grid gap-4" @submit.prevent="decide.run(removing, 'remove')">
        <UiInput v-model="reason" label="Raison" help="La personne lira cette phrase." multiline :maxlength="200" :error="decide.field('reason')" />
        <UiNotice v-if="decide.message.value" tone="error">{{ decide.message.value }}</UiNotice>
        <UiButton type="submit" variant="danger" block :pending="decide.pending.value">Retirer</UiButton>
      </form>
    </UiDialog>
  </QueryState>
</template>
