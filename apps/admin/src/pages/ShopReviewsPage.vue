<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Comptes à valider : la pièce à côté du nom, du titulaire et du lieu, puis une décision.
-->
<script setup lang="ts">
import { teamShopReviewsDecide, teamShopReviewsDocument, useAction, useTeamShopReviewsIndex, type TeamShopReviewsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, readablePhone, showToast } from '@repas/ui'
import { ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import ReasonDialog from '../components/ReasonDialog.vue'
import ShopDishes from '../components/ShopDishes.vue'
import { fullDate } from '../dates'

type Review = TeamShopReviewsIndex200DataItem
const TO_FIX = ['La photo de la pièce est floue.', 'La pièce est expirée.', 'Le titulaire du numéro est différent du nom sur la pièce.']
const { data, isPending, error, refetch } = useTeamShopReviewsIndex()
const documents = ref<Record<string, string>>({})
const chosen = ref<Review | null>(null)
const result = ref<'to_fix' | 'refused'>('to_fix')
const open = ref(false)

const show = useAction(async (review: Review) => { documents.value[review.id] = (await teamShopReviewsDocument(review.id)).url })
const approve = useAction(async (review: Review) => {
  await teamShopReviewsDecide(review.id, { result: 'approved' })
  await refetch()
  showToast({ text: `${review.shop.name} est validée` })
})

/** Ouvre la fenêtre de la raison. */
function ask(review: Review, wanted: 'to_fix' | 'refused'): void {
  chosen.value = review
  result.value = wanted
  open.value = true
}

/** Envoie la correction demandée ou le refus. */
async function decide(reason: string): Promise<void> {
  await teamShopReviewsDecide(chosen.value!.id, { result: result.value, reason })
  await refetch()
  showToast({ text: result.value === 'to_fix' ? 'Correction demandée' : 'Compte refusé' })
}
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Aucun compte n'attend" @retry="refetch()">
    <UiNotice v-if="approve.message.value ?? show.message.value" tone="error">{{ approve.message.value ?? show.message.value }}</UiNotice>
    <ul class="grid gap-4">
      <li v-for="review in data?.data" :key="review.id">
        <UiCard class="grid gap-4 lg:grid-cols-2">
          <div class="grid content-start gap-3">
            <a v-if="documents[review.id]" :href="documents[review.id]" target="_blank" rel="noreferrer"><img :src="documents[review.id]" :alt="`Pièce de ${review.person.name}`" class="max-h-100 w-full rounded-control bg-block object-contain" /></a>
            <UiButton v-else variant="secondary" :action="() => show.run(review)">Voir la pièce</UiButton>
            <p class="text-help text-soft">Chaque ouverture est notée dans le journal.</p>
          </div>
          <div class="grid content-start gap-3">
            <div><h2 class="text-sub font-bold">{{ review.shop.name }}</h2><p class="text-help text-soft">Envoyé le {{ fullDate(review.sent_at) }}</p></div>
            <UiNotice v-if="review.same_document.length" tone="error">Même pièce que : {{ review.same_document.join(', ') }}</UiNotice>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
              <dt class="text-soft">Nom sur la pièce</dt><dd class="font-semibold">{{ review.person.name }}</dd>
              <dt class="text-soft">Titulaire</dt><dd class="font-semibold">{{ review.payout?.holder_name }}</dd>
              <dt class="text-soft">Retrait</dt><dd>{{ review.payout ? `${review.payout.network.toUpperCase()} ${readablePhone(review.payout.phone)}` : '' }}</dd>
              <dt class="text-soft">Contact</dt><dd>{{ review.person.phone ? readablePhone(review.person.phone) : review.person.email }}</dd>
              <dt class="text-soft">Lieu</dt><dd>{{ [review.shop.place, review.shop.landmark, review.shop.city].filter(Boolean).join(', ') }}</dd>
            </dl>
            <p v-for="(old, i) in review.history" :key="i" class="text-help text-soft">Avant : {{ old.reason }}</p>
            <details><summary class="min-h-12 cursor-pointer content-center font-semibold text-link">Ses plats</summary><ShopDishes :shop-id="review.shop.id" /></details>
            <div class="flex flex-wrap gap-3">
              <UiButton :action="() => approve.run(review)" :disabled="!documents[review.id]">Valider</UiButton>
              <UiButton variant="secondary" @click="ask(review, 'to_fix')">À corriger</UiButton>
              <UiButton variant="danger" @click="ask(review, 'refused')">Refuser</UiButton>
            </div>
          </div>
        </UiCard>
      </li>
    </ul>
    <ReasonDialog v-model:open="open" :title="result === 'to_fix' ? 'Que faut-il corriger ?' : 'Refuser ce compte'" :action="result === 'to_fix' ? 'Demander la correction' : 'Refuser'" :examples="result === 'to_fix' ? TO_FIX : undefined" :submit="decide" />
  </QueryState>
</template>
