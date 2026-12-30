<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Nouvelle date proposée : le client accepte, ou refuse et récupère tout son argent.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { trackingDateAnswer, useAction, type TrackingShow200 } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, showToast } from '@repas/ui'
import { CalendarClock } from '@lucide/vue'

const props = defineProps<{ token: string; change: NonNullable<TrackingShow200['date_change']>; refresh: () => Promise<unknown> }>()
const answer = useAction(async (accepts: boolean) => {
  await trackingDateAnswer(props.token, { accepts })
  await props.refresh()
  showToast({ text: accepts ? 'Nouvelle date acceptée' : 'Commande annulée, nous vous remboursons' })
})
</script>

<template>
  <UiCard class="grid gap-3">
    <IconTitle :icon="CalendarClock">La vendeuse propose une autre date</IconTitle>
    <p><b class="first-letter:uppercase">{{ saySlot(change) }}</b><br />{{ change.reason }}</p>
    <UiButton block :pending="answer.pending.value" @click="answer.run(true)">Cette date me va</UiButton>
    <UiButton variant="secondary" block :pending="answer.pending.value" @click="answer.run(false)">Non, remboursez-moi</UiButton>
    <p class="text-help text-soft">Sans réponse avant {{ sayMoment(change.answer_before) }}, nous vous remboursons tout.</p>
    <UiNotice v-if="answer.message.value" tone="error">{{ answer.message.value }}</UiNotice>
  </UiCard>
</template>
