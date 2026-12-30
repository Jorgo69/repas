<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Suivi d'une commande par son lien secret : payer, montrer le code, savoir où elle en est.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 00:30
-->
<script setup lang="ts">
import { trackingCallRequest, trackingPaymentCheck, trackingPaymentsStore, trackingPosition, useAction, useTrackingShow } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiNotice, UiTimeline, showToast, money } from '@repas/ui'
import type { Position } from '~/components/place/LocateButton.vue'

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
const isLive = computed(() => Boolean(order.value && isRunning(order.value)))
const map = computed(() => directions(order.value?.pickup_place))
const position = ref<Position | null>(null)
const share = useAction(async (at: Position) => { await trackingPosition(token, at); await refetch(); showToast({ text: 'Le livreur voit votre position' }) })
watch(position, (at) => { if (at) void share.run(at) })
const callMe = useAction(async () => { await trackingCallRequest(token); await refetch() })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="order">
      <header class="grid gap-1"><h1 class="text-title font-bold">{{ ORDER_WORDS[order.status] }}</h1><p class="text-soft">Commande {{ order.reference }}, {{ order.shop.name }}</p></header>

      <template v-if="order.status === 'to_pay'">
        <UiNotice v-if="minutes > 0" tone="wait">Vos plats sont gardés {{ minutes > 90 ? `jusqu’à ${sayMoment(order.reserved_until!)}` : `encore ${minutes} min` }}.</UiNotice>
        <template v-if="order.must_accept"><p>{{ order.shop.name }} a noté cette commande pour vous. Vérifiez-la avant de payer.</p><a href="/conditions-client" target="_blank" class="flex min-h-12 w-fit items-center font-semibold text-link">Lire les conditions, 1 minute</a><UiChoice v-model="accepted" label="J’accepte les conditions" /></template>
        <UiButton block :disabled="order.must_accept && !accepted" :pending="pay.pending.value" @click="pay.run()">Payer maintenant</UiButton>
        <p class="text-center text-help text-soft">Vous avez déjà payé ? La page se met à jour toute seule.</p>
      </template>
      <template v-else-if="order.status === 'expired'">
        <UiNotice v-if="order.payment_issue" tone="wait">Votre paiement est arrivé trop tard et il ne reste plus de plat.</UiNotice>
        <template v-else><UiNotice tone="wait">Rien n’a été payé. Vos plats ne sont plus gardés.</UiNotice><UiButton block :pending="pay.pending.value" @click="pay.run()">Réessayer de payer</UiButton></template>
        <UiButton :href="`/vente/${order.sale_slug}`" variant="secondary" block>Revoir la vente</UiButton>
      </template>
      <OrderDateChange v-if="order.date_change" :token :change="order.date_change" :refresh="refetch" />
      <p v-if="order.cancel_reason">Raison : {{ order.cancel_reason }}</p>
      <UiNotice v-if="order.payment_issue && order.status !== 'expired'" tone="wait">Un paiement de trop est arrivé.</UiNotice>
      <UiNotice v-for="(refund, i) in order.refunds" :key="i" :tone="refund.is_sent ? 'ok' : 'wait'">{{ refund.is_sent ? `Nous vous avons rendu ${money(refund.amount)}.` : `Nous vous rendons ${money(refund.amount)} sur le numéro de la commande.` }}</UiNotice>
      <UiNotice v-if="pay.message.value" tone="error">{{ pay.message.value }}</UiNotice>

      <UiCard v-if="order.handover_code" class="grid justify-items-center gap-1 text-center">
        <p class="font-semibold">Votre code de remise</p>
        <p class="font-mono text-[2.5rem] leading-tight font-bold tracking-[0.2em]">{{ order.handover_code }}</p>
        <p class="text-soft">Regardez votre plat, puis donnez ce code. Ne partagez pas ce lien.</p>
      </UiCard>

      <UiCard class="grid gap-1">
        <b class="first-letter:uppercase">{{ saySlot(order.slot) }}</b>
        <template v-if="order.place"><p>Livré : {{ order.place.description }}</p><p v-if="order.place.landmark" class="text-soft">Près de {{ order.place.landmark }}</p><p v-if="order.receiver_name">Pour {{ order.receiver_name }}</p></template>
        <template v-else-if="order.pickup_place"><p>À retirer : {{ order.pickup_place.description }}</p><p v-if="order.pickup_place.landmark" class="text-soft">Près de {{ order.pickup_place.landmark }}</p><UiButton v-if="map" :href="map" variant="secondary">Itinéraire</UiButton></template>
        <p v-else>À retirer.{{ order.status === 'to_pay' ? ' L’adresse s’affiche après le paiement.' : '' }}</p>
      </UiCard>
      <section v-if="isLive && order.mode === 'delivery' && !order.place?.has_position" class="grid gap-2"><p>Vous êtes sur place ? Aidez le livreur à vous trouver.</p><PlaceLocateButton v-model="position" /><UiNotice v-if="share.message.value" tone="error">{{ share.message.value }}</UiNotice></section>
      <OrderClaimCard v-if="order.claim" :claim="order.claim" />
      <OrderRateOrder v-if="order.can_rate" :token :shop="order.shop.name" :refresh="refetch" />
      <UiCard v-if="order.rating"><b>Votre avis : {{ order.rating.score }} sur 5</b><p v-if="order.rating.comment">{{ order.rating.comment }}</p><p v-if="order.rating.reply" class="text-soft">La vendeuse : {{ order.rating.reply }}</p></UiCard>
      <UiTimeline v-if="!['to_pay', 'expired', 'cancelled'].includes(order.status)" :steps="orderTimeline(order.mode, order.status, order.steps)" />
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Ma commande</h2>
        <ul class="grid gap-2"><li v-for="(item, i) in order.items" :key="i"><b>{{ item.quantity }} {{ item.name }}</b><p v-if="item.options.length" class="text-soft">{{ item.options.join(', ') }}</p></li></ul>
        <OrderAmounts :dishes="order.amounts.dishes" :delivery="order.mode === 'delivery' ? order.amounts.delivery : null" :payment-fee="order.amounts.payment_fee" />
      </section>
      <OrderReorder v-if="order.reorder" :reorder="order.reorder" />
      <SaleFollowShop v-if="!['to_pay', 'expired'].includes(order.status)" :shop="order.shop" />
      <OrderReportProblem v-if="order.claim_types.length" :token :types="order.claim_types" :total="order.amounts.total" :refresh="refetch" />
      <OrderChangeOrder v-if="order.can_change" :token :order :refresh="refetch" />
      <template v-if="isLive">
        <UiNotice v-if="order.call_requested">La vendeuse sait que vous voulez lui parler. Elle vous appelle.</UiNotice>
        <UiButton v-else variant="secondary" block :pending="callMe.pending.value" @click="callMe.run()">Demander à être appelé</UiButton>
        <UiNotice v-if="callMe.message.value" tone="error">{{ callMe.message.value }}</UiNotice>
      </template>
      <HelpDialog :token><UiButton variant="secondary" block>Besoin d’aide</UiButton></HelpDialog>
      <OrderCancelOrder v-if="order.can_cancel" :token :refund="order.cancel_refund" :fee="order.amounts.payment_fee" :refresh="refetch" />
    </template>
  </QueryState>
</template>
