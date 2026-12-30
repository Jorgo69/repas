<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Suivi d'une commande par son lien secret : payer, montrer le code, savoir où elle en est.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { trackingCallRequest, trackingPaymentCheck, trackingPaymentsStore, trackingPosition, useAction, useTrackingShow } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiNotice, UiTimeline, STATES, showToast, money } from '@repas/ui'
import { FileText, Hand, KeyRound, LifeBuoy, Lock, MessageCircle, Phone, RotateCcw, Star, Wallet } from '@lucide/vue'
import type { Position } from '~/components/place/LocateButton.vue'

definePageMeta({ wide: true })
const token = String(useRoute().params.token)
// Le lien est un secret : ni moteur de recherche, ni site suivant
useSeoMeta({ title: 'Ma commande', robots: 'noindex, nofollow', referrer: 'no-referrer' })
const { data: order, isPending, error, refetch } = useTrackingShow(token, { query: { refetchInterval: (query) => (query.state.data?.status === 'to_pay' ? false : 20_000) } })
const now = ref(Date.now())
const minutes = computed(() => (order.value?.reserved_until ? Math.max(0, Math.ceil((Date.parse(order.value.reserved_until) - now.value) / 60_000)) : 0))
let clock: ReturnType<typeof setInterval> | undefined

/** Demande l'état réel du paiement : le retour du client ne prouve rien. */
async function check(): Promise<void> {
  now.value = Date.now()
  if (order.value && order.value.status !== 'to_pay') return
  await trackingPaymentCheck(token).catch(() => undefined)
  await refetch()
}
onMounted(() => { void check(); clock = setInterval(() => { if (!document.hidden) void check() }, 5000) })
onUnmounted(() => clearInterval(clock))

/** Commande notée par la vendeuse : c'est au client d'accepter */
const accepted = ref(false)
const pay = useAction(async () => {
  const { url } = await trackingPaymentsStore(token, { accept_terms: accepted.value })
  if (url) location.href = url
  else await refetch()
})
/** Couleur du rond d'état, la même que partout ailleurs. */
const TONES = { neutral: 'bg-block', ok: 'bg-ok-block', wait: 'bg-wait-block', error: 'bg-error-block', action: 'bg-action text-on-action' }
const isLive = computed(() => Boolean(order.value && isRunning(order.value)))
const position = ref<Position | null>(null)
const share = useAction(async (at: Position) => { await trackingPosition(token, at); await refetch(); showToast({ text: 'Le livreur voit votre position' }) })
watch(position, (at) => { if (at) void share.run(at) })
const callMe = useAction(async () => { await trackingCallRequest(token); await refetch() })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="order">
      <header class="flex items-center gap-4">
        <span class="grid size-14 shrink-0 place-items-center rounded-full lg:size-16" :class="TONES[STATES[order.status].tone]"><component :is="STATES[order.status].icon" :size="30" aria-hidden="true" /></span>
        <div class="grid gap-0.5"><h1 class="text-title font-bold">{{ ORDER_WORDS[order.status] }}</h1><p v-if="orderNews(order)">{{ orderNews(order) }}</p><p class="text-soft">Commande {{ order.reference }}, {{ order.shop.name }}</p></div>
      </header>

      <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6">
        <!-- À gauche, ce qui bouge et ce qu'il faut faire ; à droite, ce qui ne change pas -->
        <div class="grid gap-4">
          <UiCard v-if="order.status === 'to_pay'" class="grid gap-3 lg:p-5">
            <UiNotice v-if="minutes > 0" tone="wait">Vos plats sont gardés {{ minutes > 90 ? `jusqu’à ${sayMoment(order.reserved_until!)}` : `encore ${minutes} min` }}.</UiNotice>
            <template v-if="order.must_accept"><p>{{ order.shop.name }} a noté cette commande pour vous. Vérifiez-la avant de payer.</p><a href="/conditions-client" target="_blank" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link"><FileText :size="20" aria-hidden="true" />Lire les conditions, 1 minute</a><UiChoice v-model="accepted" label="J’accepte les conditions" /></template>
            <UiButton block :disabled="order.must_accept && !accepted" :pending="pay.pending.value" @click="pay.run()"><Lock :size="20" aria-hidden="true" />Payer maintenant</UiButton>
            <p class="text-center text-help text-soft">Vous avez déjà payé ? La page se met à jour toute seule.</p>
          </UiCard>
          <UiCard v-else-if="order.status === 'expired'" class="grid gap-3 lg:p-5">
            <UiNotice v-if="order.payment_issue" tone="wait">Votre paiement est arrivé trop tard et il ne reste plus de plat.</UiNotice>
            <template v-else><UiNotice tone="wait">Rien n’a été payé. Vos plats ne sont plus gardés.</UiNotice><UiButton block :pending="pay.pending.value" @click="pay.run()"><RotateCcw :size="20" aria-hidden="true" />Réessayer de payer</UiButton></template>
            <UiButton :href="`/vente/${order.sale_slug}`" variant="secondary" block>Revoir la vente</UiButton>
          </UiCard>
          <OrderDateChange v-if="order.date_change" :token :change="order.date_change" :refresh="refetch" />
          <IconLine v-if="order.cancel_reason" :icon="MessageCircle">Raison : {{ order.cancel_reason }}</IconLine>
          <UiNotice v-if="order.payment_issue && order.status !== 'expired'" tone="wait">Un paiement de trop est arrivé.</UiNotice>
          <UiNotice v-for="(refund, i) in order.refunds" :key="i" :tone="refund.is_sent ? 'ok' : 'wait'"><span class="flex items-start gap-2"><Wallet :size="20" class="mt-0.5 shrink-0" aria-hidden="true" />{{ refund.is_sent ? `Nous vous avons rendu ${money(refund.amount)}.` : `Nous vous rendons ${money(refund.amount)} sur le numéro de la commande.` }}</span></UiNotice>
          <UiNotice v-if="pay.message.value" tone="error">{{ pay.message.value }}</UiNotice>

          <UiCard v-if="order.handover_code" class="grid justify-items-center gap-1 text-center lg:p-5">
            <p class="flex items-center gap-2 font-semibold"><KeyRound :size="20" class="text-link" aria-hidden="true" />Votre code de remise</p>
            <p class="font-mono text-[2.5rem] leading-tight font-bold tracking-[0.2em]">{{ order.handover_code }}</p>
            <p class="text-soft">Regardez votre plat, puis donnez ce code. Ne partagez pas ce lien.</p>
          </UiCard>
          <UiCard v-if="!['to_pay', 'expired', 'cancelled'].includes(order.status)" class="lg:p-5"><UiTimeline :steps="orderTimeline(order.mode, order.status, order.steps)" /></UiCard>
          <UiCard v-if="isLive && order.mode === 'delivery' && !order.place?.has_position" class="grid gap-2 lg:p-5"><IconLine :icon="Hand">Vous êtes sur place ? Aidez le livreur à vous trouver.</IconLine><PlaceLocateButton v-model="position" /><UiNotice v-if="share.message.value" tone="error">{{ share.message.value }}</UiNotice></UiCard>
          <OrderClaimCard v-if="order.claim" :claim="order.claim" />
          <OrderRateOrder v-if="order.can_rate" :token :shop="order.shop.name" :refresh="refetch" />
          <UiCard v-if="order.rating"><IconLine :icon="Star"><b>Votre avis : {{ order.rating.score }} sur 5</b></IconLine><p v-if="order.rating.comment">{{ order.rating.comment }}</p><p v-if="order.rating.reply" class="text-soft">La vendeuse : {{ order.rating.reply }}</p></UiCard>
        </div>

        <div class="grid gap-4">
          <OrderSummary :order />
          <section aria-label="Actions" class="grid gap-3">
            <OrderReorder v-if="order.reorder" :reorder="order.reorder" />
            <OrderReportProblem v-if="order.claim_types.length" :token :types="order.claim_types" :total="order.amounts.total" :refresh="refetch" />
            <OrderChangeOrder v-if="order.can_change" :token :order :refresh="refetch" />
            <template v-if="isLive">
              <UiNotice v-if="order.call_requested">La vendeuse sait que vous voulez lui parler. Elle vous appelle.</UiNotice>
              <UiButton v-else variant="secondary" block :pending="callMe.pending.value" @click="callMe.run()"><Phone :size="20" aria-hidden="true" />Demander à être appelé</UiButton>
              <UiNotice v-if="callMe.message.value" tone="error">{{ callMe.message.value }}</UiNotice>
            </template>
            <SaleFollowShop v-if="!['to_pay', 'expired'].includes(order.status)" :shop="order.shop" />
            <HelpDialog :token><UiButton variant="secondary" block><LifeBuoy :size="20" aria-hidden="true" />Besoin d’aide</UiButton></HelpDialog>
            <OrderCancelOrder v-if="order.can_cancel" :token :refund="order.cancel_refund" :fee="order.amounts.payment_fee" :refresh="refetch" />
          </section>
        </div>
      </div>
    </template>
  </QueryState>
</template>
