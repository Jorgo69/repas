<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Commander sans compte : jour, lieu, coordonnées, total, puis paiement.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { ordersStore, trackingPaymentsStore, useAction, useConfig } from '@repas/contracts'
import { UiButton, UiChoice, UiEmpty, UiInput, UiNotice, UiPhoneInput, UiSegmented, money } from '@repas/ui'
import { ArrowUp, CalendarDays, CircleUser, FileText, Lock, ReceiptText, ShoppingBasket, Store, Truck } from '@lucide/vue'
import type { OrderPlace } from '~/components/order/DeliveryPlace.vue'

definePageMeta({ wide: true })
const slug = String(useRoute().params.slug)
useSeoMeta({ title: 'Ma commande', robots: 'noindex' })
const { sale, query, lines, total, setQuantity, clear } = useCart(slug)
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
const hasPlace = computed(() => mode.value === 'pickup' || (Boolean(form.place.description.trim()) && toPay.value !== null))
const hasPerson = computed(() => form.name.trim().length >= 2 && Boolean(form.phone))
/** Première chose qui manque : le bouton la nomme et y amène. */
const missing = computed(() => {
  if (!slotId.value) return { text: 'Choisissez un jour', at: 'etape-jour' }
  if (mode.value === 'delivery' && !form.place.description.trim()) return { text: 'Dites où livrer', at: 'etape-lieu' }
  if (!hasPlace.value) return { text: 'Ajoutez votre position ou un repère', at: 'etape-lieu' }
  if (!hasPerson.value) return { text: 'Donnez votre nom et votre numéro', at: 'etape-vous' }
  return accepted.value ? null : { text: 'Acceptez les conditions', at: 'etape-conditions' }
})

/** Amène sur une partie du formulaire, dans le premier champ encore vide. */
function goTo(id: string): void {
  const part = document.getElementById(id)
  const fields = [...(part?.querySelectorAll<HTMLInputElement>('input:not(:disabled), textarea') ?? [])]
  part?.scrollIntoView({ block: 'center' })
  ;(fields.find((one) => ['radio', 'checkbox'].includes(one.type) || !one.value) ?? fields[0])?.focus({ preventScroll: true })
}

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

/** Montre ce qui manque, ou envoie. Si le prix ou le stock a changé, la vente est relue tout de suite. */
async function send(): Promise<void> {
  if (missing.value) return goTo(missing.value.at)
  if (await order.run()) return
  await query.refetch()
  // Une réponse refusée peut être plus haut que l'écran : on y va
  document.querySelector<HTMLElement>('form [aria-invalid="true"]')?.focus()
}
</script>

<template>
  <PageTitle title="Ma commande" :back="`/vente/${slug}`" />
  <QueryState :pending="query.isPending.value" :error="query.error.value" @retry="query.refetch()">
    <UiNotice v-if="sale && sale.state !== 'open'" tone="wait">Les commandes sont fermées.</UiNotice>
    <UiEmpty v-else-if="!lines.length" title="Votre panier est vide" text="Choisissez d’abord un plat." :icon="ShoppingBasket"><UiButton :href="`/vente/${slug}`">Voir les plats</UiButton></UiEmpty>
    <form v-else-if="sale" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6" novalidate @submit.prevent="send">
      <div class="grid gap-4">
        <OrderFormStep id="etape-jour" :icon="CalendarDays" title="Quand ?" :done="Boolean(slotId)">
          <div role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="slotId" type="radio" name="jour" :value="slot.id" :label="capital(saySlot(slot))" class="-mx-2 px-2 last:border-b-0 has-checked:bg-block has-checked:font-semibold" /></div>
        </OrderFormStep>
        <OrderFormStep id="etape-lieu" :icon="mode === 'delivery' ? Truck : Store" :title="mode === 'delivery' ? 'Livraison' : 'Retrait'" :done="hasPlace">
          <UiSegmented v-if="sale.allows_delivery && sale.allows_pickup" v-model="mode" label="Comment ?" :options="[{ value: 'delivery', label: 'On me livre', icon: Truck }, { value: 'pickup', label: 'Je viens chercher', icon: Store }]" />
          <OrderDeliveryPlace v-if="mode === 'delivery'" v-model="form.place" v-model:price="deliveryPrice" :sale-slug="slug" :field="order.field" :can-pickup="sale.allows_pickup" />
          <p v-else>À {{ sale.shop.city }}. L’adresse s’affiche après le paiement.</p>
        </OrderFormStep>
        <OrderFormStep id="etape-vous" :icon="CircleUser" title="Vous" :done="hasPerson">
          <div class="grid gap-4 sm:grid-cols-2">
            <UiInput v-model="form.name" label="Votre nom" autocomplete="name" :maxlength="80" :error="order.field('customer.name')" />
            <UiPhoneInput v-model="form.phone" label="Votre numéro" :error="order.field('customer.phone')" />
          </div>
          <UiInput v-model="form.email" label="Votre email" type="email" autocomplete="email" optional help="Pour recevoir votre reçu et votre suivi, gratuitement." :error="order.field('customer.email')" />
        </OrderFormStep>
      </div>
      <!-- Téléphone : la suite du formulaire, bouton collé en bas. Ordinateur : colonne fixe à droite. -->
      <aside aria-label="Récapitulatif" class="contents lg:sticky lg:top-24 lg:block lg:max-h-[calc(100dvh-7.5rem)] lg:overflow-y-auto lg:rounded-card lg:border lg:border-line lg:bg-page">
        <div class="grid gap-4 rounded-card border border-line p-3.5 lg:border-0 lg:p-5">
          <IconTitle :icon="ReceiptText">{{ sale.shop.name }}</IconTitle>
          <ul aria-label="Mes plats" class="grid gap-4"><li v-for="line in lines" :key="line.index"><CartLine :line compact :error="order.field(`items.${line.index}.quantity`) ?? order.field(`items.${line.index}.option_ids`)" @change="setQuantity(line.index, $event)" /></li></ul>
          <div class="border-t border-line pt-4"><OrderAmounts :dishes="total" :delivery="mode === 'delivery' ? delivery : null" :awaits-place="mode === 'delivery' && delivery === null" :payment-fee="fee" /></div>
          <p class="text-help text-soft">Annulation possible jusqu’à {{ sayMoment(sale.closes_at) }}. Vous êtes remboursé, sauf les frais de paiement.</p>
          <div id="etape-conditions" class="scroll-mt-24">
            <a href="/conditions-client" target="_blank" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link"><FileText :size="20" aria-hidden="true" />Lire les conditions, 1 minute</a>
            <UiChoice v-model="accepted" label="J’accepte les conditions" class="border-b-0" />
          </div>
        </div>
        <div class="sticky bottom-0 z-10 -mx-4 grid gap-2 border-t border-line bg-page px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:mx-0 lg:px-5">
          <UiNotice v-if="order.message.value" tone="error">{{ order.message.value }}</UiNotice>
          <UiButton type="submit" block :pending="order.pending.value"><component :is="missing ? ArrowUp : Lock" :size="20" aria-hidden="true" />{{ missing ? missing.text : `Payer ${money(toPay ?? 0)}` }}</UiButton>
        </div>
      </aside>
    </form>
  </QueryState>
</template>
