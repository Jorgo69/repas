<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Problèmes signalés par ses clients : d'accord, ou sa version.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopClaimsAnswer, useAction, useMyShopClaimsIndex, type MyShopClaimsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiEmpty, UiInput, UiNotice, UiPill, money } from '@repas/ui'
import { Check, CircleCheck, Clock, HandCoins, MessageCircle, ReceiptText, X } from '@lucide/vue'

type Claim = MyShopClaimsIndex200DataItem
definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data, isPending, error, refetch } = useMyShopClaimsIndex()
const refusing = ref<Claim | null>(null)
const text = ref('')
const answer = useAction(async (claim: Claim, agrees: boolean) => {
  await myShopClaimsAnswer(claim.id, { agrees, answer: agrees ? undefined : text.value })
  await refetch()
  refusing.value = null
  text.value = ''
})

/** Ce que le client demande, en une phrase. */
function wish(claim: Claim): string {
  if (claim.wish === 'new_dish') return 'Il veut un autre plat.'
  return claim.wish === 'full_refund' ? `Il veut tout son argent, ${money(claim.wished_amount ?? 0)}.` : `Il veut ${money(claim.wished_amount ?? 0)}.`
}
/** Où en est le problème. */
function state(claim: Claim): { label: string; tone: 'wait' | 'neutral' } {
  if (claim.status === 'reported') return { label: 'À répondre', tone: 'wait' }
  if (claim.status === 'to_decide') return { label: 'Notre équipe décide', tone: 'wait' }
  return { label: claim.status === 'refused' ? 'Demande refusée' : claim.outcome === 'refund' ? `${money(claim.refund_amount ?? 0)} rendus` : 'Autre plat à donner', tone: 'neutral' }
}
</script>

<template>
  <PageTitle title="Problèmes" back="/ma-boutique" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" title="Aucun problème signalé" :icon="CircleCheck" />
    <div v-else class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 xl:grid-cols-2">
      <UiCard v-for="claim in data.data" :key="claim.id" class="grid gap-2 lg:p-5">
        <div class="flex items-start justify-between gap-3"><h2 class="font-bold">{{ claim.name }}</h2><UiPill :tone="state(claim).tone">{{ state(claim).label }}</UiPill></div>
        <IconLine :icon="ReceiptText" class="text-soft">{{ claim.reference }}, {{ claim.items.map((item) => `${item.quantity} ${item.name}`).join(', ') }}</IconLine>
        <p><b>{{ CLAIM_WORDS[claim.type] }}.</b> {{ claim.description }}</p>
        <a v-for="(photo, i) in claim.photos" :key="photo" :href="photo" target="_blank" rel="noopener"><img :src="photo" :alt="`Photo ${i + 1} envoyée par ${claim.name}`" class="max-h-60 rounded-control" loading="lazy" /></a>
        <IconLine :icon="HandCoins">{{ wish(claim) }}</IconLine>
        <IconLine v-if="claim.shop_answer" :icon="MessageCircle">Votre réponse : {{ claim.shop_answer }}</IconLine>
        <p v-if="claim.decision_reason">Notre équipe : {{ claim.decision_reason }}</p>
        <template v-if="claim.status === 'reported'">
          <IconLine :icon="Clock" class="text-soft">Répondez avant {{ sayMoment(claim.answer_before) }}. Ensuite, notre équipe décide.</IconLine>
          <UiNotice v-if="answer.message.value && !refusing" tone="error">{{ answer.message.value }}</UiNotice>
          <div class="flex flex-wrap gap-2"><UiButton :pending="answer.pending.value" @click="answer.run(claim, true)"><Check :size="20" aria-hidden="true" />D’accord</UiButton><UiButton variant="secondary" @click="refusing = claim"><X :size="20" aria-hidden="true" />Pas d’accord</UiButton></div>
        </template>
      </UiCard>
    </div>
    <UiDialog :open="Boolean(refusing)" title="Votre version" text="Notre équipe lit les deux versions, puis décide." sheet @update:open="refusing = null">
      <form class="grid gap-4" @submit.prevent="answer.run(refusing!, false)">
        <UiInput v-model="text" label="Que s’est-il passé ?" multiline :maxlength="1000" :error="answer.field('answer') ?? answer.message.value" />
        <UiButton type="submit" block :pending="answer.pending.value" :disabled="text.trim().length < 3">Envoyer</UiButton>
      </form>
    </UiDialog>
  </QueryState>
</template>
