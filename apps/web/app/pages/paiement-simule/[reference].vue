<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Fausse page de paiement, pour développer et tester sans argent. L'API la refuse en ligne.
-->
<script setup lang="ts">
import { simulatedPaymentsStore, useAction, type SimulatedPaymentsStoreBodyResult } from '@repas/contracts'
import { UiButton, UiNotice } from '@repas/ui'

const reference = String(useRoute().params.reference)
useSeoMeta({ title: 'Paiement d’essai', robots: 'noindex' })
const answer = useAction(async (result: SimulatedPaymentsStoreBodyResult) => {
  const { return_url } = await simulatedPaymentsStore(reference, { result })
  await navigateTo(return_url, { external: true })
})
</script>

<template>
  <PageTitle title="Paiement d’essai" text="Aucun argent ne bouge ici." />
  <p class="font-mono">{{ reference }}</p>
  <UiButton block @click="answer.run('approved')">Paiement réussi</UiButton>
  <UiButton variant="secondary" block @click="answer.run('refused')">Paiement refusé</UiButton>
  <UiButton variant="secondary" block @click="answer.run('wrong_amount')">Mauvaise somme</UiButton>
  <UiNotice v-if="answer.message.value" tone="error">{{ answer.message.value }}</UiNotice>
</template>
