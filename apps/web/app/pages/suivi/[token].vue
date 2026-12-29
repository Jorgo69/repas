<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Suivi d'une commande par son lien secret : payer, montrer le code, savoir où elle en est.
-->
<script setup lang="ts">
import { trackingPaymentCheck, trackingPaymentsStore, useAction, useTrackingShow } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, UiTimeline } from '@repas/ui'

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

const pay = useAction(async () => {
  const { url } = await trackingPaymentsStore(token)
  if (url) location.href = url
  else await refetch()
})
const isRunning = computed(() => order.value && !['to_pay', 'expired', 'cancelled'].includes(order.value.status))
const map = computed(() => {
  const at = order.value?.pickup_place
  return at?.latitude ? `https://www.google.com/maps/dir/?api=1&destination=${at.latitude},${at.longitude}` : null
})
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="order">
      <header class="grid gap-1"><h1 class="text-title font-bold">{{ ORDER_WORDS[order.status] }}</h1><p class="text-soft">Commande {{ order.reference }}, {{ order.shop.name }}</p></header>

      <template v-if="order.status === 'to_pay'">
        <UiNotice v-if="minutes > 0" tone="wait">Vos plats sont gardés encore {{ minutes }} min.</UiNotice>
        <UiButton block :pending="pay.pending.value" @click="pay.run()">Payer maintenant</UiButton>
        <p class="text-center text-help text-soft">Vous avez déjà payé ? La page se met à jour toute seule.</p>
      </template>
      <template v-else-if="order.status === 'expired'">
        <UiNotice v-if="order.payment_issue" tone="wait">Votre paiement est arrivé trop tard et il ne reste plus de plat. Notre équipe vous rend votre argent, sans frais.</UiNotice>
        <template v-else><UiNotice tone="wait">Rien n’a été payé. Vos plats ne sont plus gardés.</UiNotice><UiButton block :pending="pay.pending.value" @click="pay.run()">Réessayer de payer</UiButton></template>
        <UiButton :href="`/vente/${order.sale_slug}`" variant="secondary" block>Revoir la vente</UiButton>
      </template>
      <UiNotice v-if="order.payment_issue && order.status !== 'expired'" tone="wait">Un paiement de trop est arrivé. Notre équipe vous le rend, sans frais.</UiNotice>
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
        <p v-else>À retirer. L’adresse s’affiche après le paiement.</p>
      </UiCard>
      <UiTimeline v-if="isRunning" :steps="orderTimeline(order.mode, order.status, order.steps)" />
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Ma commande</h2>
        <ul class="grid gap-2"><li v-for="(item, i) in order.items" :key="i"><b>{{ item.quantity }} {{ item.name }}</b><p v-if="item.options.length" class="text-soft">{{ item.options.join(', ') }}</p></li></ul>
        <OrderAmounts :dishes="order.amounts.dishes" :delivery="order.mode === 'delivery' ? order.amounts.delivery : null" :payment-fee="order.amounts.payment_fee" />
      </section>
    </template>
  </QueryState>
</template>
