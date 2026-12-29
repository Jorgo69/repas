<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Où en est le problème signalé par le client.
-->
<script setup lang="ts">
import type { TrackingShow200 } from '@repas/contracts'
import { UiCard, money } from '@repas/ui'

const props = defineProps<{ claim: NonNullable<TrackingShow200['claim']> }>()
const title = computed(() => {
  const { status, outcome, refund_amount } = props.claim
  if (status === 'reported') return 'La vendeuse va répondre.'
  if (status === 'to_decide') return 'Notre équipe décide.'
  if (status === 'refused') return 'Demande refusée.'
  return outcome === 'refund' ? `Accepté : ${money(refund_amount ?? 0)} pour vous.` : 'La vendeuse vous doit un autre plat. Elle vous appelle.'
})
</script>

<template>
  <UiCard class="grid gap-1"><p class="text-help text-soft">Votre problème : {{ CLAIM_WORDS[claim.type] }}</p><b>{{ title }}</b><p v-if="claim.shop_answer">La vendeuse : {{ claim.shop_answer }}</p><p v-if="claim.decision_reason">Notre équipe : {{ claim.decision_reason }}</p></UiCard>
</template>
