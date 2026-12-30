<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Fausse page de paiement, pour développer et tester sans argent. L'API la refuse en ligne.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 15:24
-->
<script setup lang="ts">
import { simulatedPaymentsStore, useAction, type SimulatedPaymentsStoreBodyResult } from '@repas/contracts'
import { UiButton, UiNotice } from '@repas/ui'
import { Check, CircleAlert, X } from '@lucide/vue'

const reference = String(useRoute().params.reference)
useSeoMeta({ title: 'Paiement d’essai', robots: 'noindex' })
const answer = useAction(async (result: SimulatedPaymentsStoreBodyResult) => {
  const { return_url } = await simulatedPaymentsStore(reference, { result })
  await navigateTo(return_url, { external: true })
})
</script>

<template>
  <PageTitle title="Paiement d’essai" text="Cette page remplace FedaPay pendant les essais. Vos clients ne la verront jamais, et aucun argent ne bouge." />
  <p>Paiement <span class="font-mono">{{ reference }}</span></p>
  <UiNotice v-if="answer.message.value" tone="error">{{ answer.message.value }}</UiNotice>
  <UiButton block @click="answer.run('approved')"><Check :size="20" aria-hidden="true" />Paiement réussi</UiButton>
  <section class="grid gap-4 rounded-card border border-line p-3.5" aria-labelledby="problemes">
    <h2 id="problemes" class="text-sub font-bold">Ou tester un problème</h2>
    <div class="grid gap-1.5"><UiButton variant="secondary" block @click="answer.run('refused')"><X :size="20" aria-hidden="true" />Paiement refusé</UiButton><p class="text-help text-soft">Le client n’a pas assez d’argent, ou il annule.</p></div>
    <div class="grid gap-1.5"><UiButton variant="secondary" block @click="answer.run('wrong_amount')"><CircleAlert :size="20" aria-hidden="true" />Mauvaise somme</UiButton><p class="text-help text-soft">La somme reçue n’est pas celle demandée.</p></div>
  </section>
</template>
