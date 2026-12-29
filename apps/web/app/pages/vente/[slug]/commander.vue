<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Commander sans compte : jour, lieu, coordonnées, total, puis paiement.
-->
<script setup lang="ts">
import { ordersStore, trackingPaymentsStore, useAction, useConfig } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiCounter, UiEmpty, UiInput, UiNotice, UiPhoneInput, UiSegmented, money } from '@repas/ui'
import { ShoppingBag } from '@lucide/vue'
import type { OrderPlace } from '~/components/order/DeliveryPlace.vue'

const slug = String(useRoute().params.slug)
useSeoMeta({ title: 'Ma commande', robots: 'noindex' })
const { sale, query, items, lines, total, clear } = useCart(slug)
const { data: config } = useConfig()
// Nom et numéro servent d'une commande à l'autre ; le lieu aussi
const { form } = useDraft('client', { name: '', phone: '', email: '', place: { description: '', landmark: null, position: null, for_other: false, receiver_name: '', receiver_phone: '' } as OrderPlace })
const slotId = ref('')
const mode = ref<'delivery' | 'pickup'>('delivery')
const deliveryPrice = ref<number | null>(null)
const accepted = ref(false)

watch(sale, (one) => {
  if (!one) return
  if (!one.slots.some((slot) => slot.id === slotId.value)) slotId.value = one.slots.length === 1 ? one.slots[0]!.id : ''
  if (!one.allows_delivery) mode.value = 'pickup'
  else if (!one.allows_pickup) mode.value = 'delivery'
}, { immediate: true })

const delivery = computed(() => (mode.value === 'delivery' ? deliveryPrice.value : 0))
const fee = computed(() => paymentFee(total.value + (delivery.value ?? 0), config.value?.payment_fee_rate_bp ?? 0))
const toPay = computed(() => (delivery.value === null ? null : total.value + delivery.value + fee.value))
/** Ce qui manque encore, dit simplement sous le bouton. */
const missing = computed(() => {
  if (!slotId.value) return 'Choisissez un jour.'
  if (mode.value === 'delivery' && !form.place.description.trim()) return 'Dites où livrer.'
  if (toPay.value === null) return 'Donnez votre position ou un repère.'
  if (form.name.trim().length < 2 || !form.phone) return 'Donnez votre nom et votre numéro.'
  return accepted.value ? null : 'Acceptez les conditions.'
})

const order = useAction(async () => {
  const { place } = form
  const made = await ordersStore({
    sale_slug: slug, slot_id: slotId.value, mode: mode.value, items: lines.value.map((line) => line.item), expected_total: toPay.value, accept_terms: true,
    customer: { name: form.name, phone: form.phone, email: form.email.trim() || null },
    ...(mode.value === 'delivery' ? {
      place: { description: place.description, landmark_id: place.position ? null : (place.landmark?.id ?? null), ...place.position },
      receiver: place.for_other ? { name: place.receiver_name, phone: place.receiver_phone } : null,
    } : {}),
  })
  clear()
  const page = `/suivi/${made.tracking_token}`
  // Retour en arrière depuis la page de paiement : on retombe sur le suivi, pas sur un panier vide
  await navigateTo(page, { replace: true })
  const { url } = await trackingPaymentsStore(made.tracking_token).catch(() => ({ url: null }))
  if (url) location.href = url
})

/** Envoie. Si le prix ou le stock a changé, la vente est relue tout de suite. */
async function send(): Promise<void> {
  if (!missing.value && !(await order.run())) await query.refetch()
}

/** Change une quantité ; à zéro, le plat s'en va. */
function setQuantity(index: number, quantity: number): void {
  if (quantity <= 0) items.value.splice(index, 1)
  else items.value[index]!.quantity = quantity
}
</script>

<template>
  <PageTitle title="Ma commande" :back="`/vente/${slug}`" />
  <QueryState :pending="query.isPending.value" :error="query.error.value" @retry="query.refetch()">
    <UiNotice v-if="sale && sale.state !== 'open'" tone="wait">Les commandes sont fermées.</UiNotice>
    <UiEmpty v-else-if="!lines.length" title="Votre panier est vide" text="Choisissez d’abord un plat." :icon="ShoppingBag"><UiButton :href="`/vente/${slug}`">Voir les plats</UiButton></UiEmpty>
    <form v-else-if="sale" class="grid gap-7" @submit.prevent="send">
      <section class="grid gap-3" aria-label="Mes plats">
        <UiCard v-for="line in lines" :key="line.index" class="grid gap-2">
          <div class="flex justify-between gap-3"><b>{{ line.dish.name }}</b><b class="tabular-nums">{{ money(line.unit * line.item.quantity) }}</b></div>
          <p v-if="line.options.length" class="text-soft">{{ line.options.map((option) => option.name).join(', ') }}</p>
          <UiCounter :model-value="line.item.quantity" :label="`Quantité de ${line.dish.name}`" :min="0" :max="Math.min(line.dish.left, line.dish.max_per_customer ?? 100)" @update:model-value="setQuantity(line.index, $event ?? 0)" />
          <p v-if="order.field(`items.${line.index}.quantity`) ?? order.field(`items.${line.index}.option_ids`)" class="font-semibold text-error">{{ order.field(`items.${line.index}.quantity`) ?? order.field(`items.${line.index}.option_ids`) }}</p>
        </UiCard>
      </section>
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Quand ?</h2>
        <div role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="slotId" type="radio" name="jour" :value="slot.id" :label="saySlot(slot)" class="first-letter:uppercase" /></div>
      </section>
      <section class="grid gap-4">
        <h2 class="text-sub font-bold">{{ mode === 'delivery' ? 'Livraison' : 'Retrait' }}</h2>
        <UiSegmented v-if="sale.allows_delivery && sale.allows_pickup" v-model="mode" label="Comment ?" :options="[{ value: 'delivery', label: 'On me livre' }, { value: 'pickup', label: 'Je viens chercher' }]" />
        <OrderDeliveryPlace v-if="mode === 'delivery'" v-model="form.place" v-model:price="deliveryPrice" :sale-slug="slug" :field="order.field" :can-pickup="sale.allows_pickup" />
        <p v-else>À {{ sale.shop.city }}. L’adresse s’affiche après le paiement.</p>
      </section>
      <section class="grid gap-4">
        <h2 class="text-sub font-bold">Vous</h2>
        <UiInput v-model="form.name" label="Votre nom" autocomplete="name" :maxlength="80" :error="order.field('customer.name')" />
        <UiPhoneInput v-model="form.phone" label="Votre numéro" :error="order.field('customer.phone')" />
        <UiInput v-model="form.email" label="Votre email" type="email" autocomplete="email" optional help="Pour recevoir votre reçu et votre suivi, gratuitement." :error="order.field('customer.email')" />
      </section>
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Total</h2>
        <OrderAmounts :dishes="total" :delivery="mode === 'delivery' ? delivery : null" :payment-fee="fee" />
        <p class="text-soft">Annulation possible jusqu’à {{ sayMoment(sale.closes_at) }}. Vous êtes remboursé, sauf les frais de paiement.</p>
        <a href="/conditions-client" target="_blank" class="flex min-h-12 w-fit items-center font-semibold text-link">Lire les conditions, 1 minute</a>
        <UiChoice v-model="accepted" label="J’accepte les conditions" />
        <UiNotice v-if="order.message.value" tone="error">{{ order.message.value }}</UiNotice>
        <UiButton type="submit" block :disabled="Boolean(missing)" :pending="order.pending.value">Payer {{ toPay === null ? '' : money(toPay) }}</UiButton>
        <p v-if="missing" class="text-center text-help text-soft">{{ missing }}</p>
      </section>
    </form>
  </QueryState>
</template>
