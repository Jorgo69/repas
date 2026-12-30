<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Commander sans compte : jour, lieu, coordonnées, total, puis paiement.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { ordersStore, trackingPaymentsStore, useAction, useConfig } from '@repas/contracts'
import { UiButton, UiChoice, UiEmpty, UiInput, UiNotice, UiPhoneInput, UiSegmented, hideToast, money } from '@repas/ui'
import { CalendarDays, CircleUser, FileText, ReceiptText, ShoppingBasket, Store, Truck, Wallet } from '@lucide/vue'
import type { OrderPlace } from '~/components/order/DeliveryPlace.vue'

definePageMeta({ wide: true })
const slug = String(useRoute().params.slug)
useSeoMeta({ title: 'Ma commande', robots: 'noindex' })
const { sale, query, lines, total, setQuantity, clear } = useCart(slug)
const { data: config } = useConfig()
const cityId = computed(() => config.value?.cities.find((one) => one.name === sale.value?.shop.city)?.id)
// Nom et numéro servent d'une commande à l'autre ; le lieu aussi
const { form } = useDraft('client', { name: '', phone: '', email: '', place: { description: '', landmark: null, position: null, for_other: false, receiver_name: '', receiver_phone: '' } as OrderPlace })
// « Ajouté au panier » n'a plus de sens ici, et cacherait ce qui manque
onMounted(hideToast)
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
/** Tout ce qu'il faut pour payer, dans l'ordre de l'écran. */
const needs = useNeeds(computed(() => {
  const { place } = form
  const isDelivered = mode.value === 'delivery'
  const hasSpot = Boolean(place.position || place.landmark)
  return [
    { key: 'slot_id', name: 'le jour', text: 'Choisissez un jour.', ok: Boolean(slotId.value) },
    { key: 'place.description', name: 'le lieu', text: 'Dites où livrer.', ok: !isDelivered || Boolean(place.description.trim()) },
    { key: 'place.landmark_id', name: hasSpot ? 'un lieu que la vendeuse livre' : 'votre position ou un repère', text: hasSpot ? 'Choisissez un lieu plus proche.' : 'Ajoutez votre position ou un repère.', ok: !isDelivered || toPay.value !== null },
    { key: 'receiver.name', name: 'le nom de l’autre personne', text: 'Donnez son nom.', ok: !isDelivered || !place.for_other || place.receiver_name.trim().length >= 2 },
    { key: 'receiver.phone', name: 'le numéro de l’autre personne', text: 'Donnez son numéro.', ok: !isDelivered || !place.for_other || Boolean(place.receiver_phone) },
    { key: 'customer.name', name: 'votre nom', text: 'Donnez votre nom.', ok: form.name.trim().length >= 2 },
    { key: 'customer.phone', name: 'votre numéro', text: 'Donnez votre numéro.', ok: Boolean(form.phone) },
    { key: 'customer.email', name: 'un email valable', text: 'Cet email n’est pas complet. Exemple : nom@exemple.com.', ok: !form.email.trim() || isEmail(form.email) },
    { key: 'accept_terms', name: 'les conditions', text: 'Acceptez les conditions pour payer.', ok: accepted.value },
  ]
}))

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

/** Le message d'un champ : ce qui manque, sinon la réponse du serveur. */
const say = (key: string) => needs.error(key) ?? order.field(key)

/** Montre ce qui manque, ou envoie. Si le prix ou le stock a changé, la vente est relue tout de suite. */
async function send(): Promise<void> {
  if (!(await needs.check())) return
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
    <form v-else-if="sale" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6" novalidate @focusin="needs.enter" @focusout="needs.leave" @submit.prevent="send">
      <div class="grid gap-4">
        <OrderFormStep data-champ="slot_id" :icon="CalendarDays" title="Quand ?" :done="Boolean(slotId)" :error="say('slot_id')">
          <div role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="slotId" type="radio" name="jour" :value="slot.id" :label="capital(saySlot(slot))" class="-mx-2 px-2 last:border-b-0 has-checked:bg-block has-checked:font-semibold" /></div>
        </OrderFormStep>
        <OrderFormStep :icon="mode === 'delivery' ? Truck : Store" :title="mode === 'delivery' ? 'Livraison' : 'Retrait'" :done="hasPlace" :alarm="['place.description', 'place.landmark_id', 'receiver.name', 'receiver.phone'].some(say)">
          <UiSegmented v-if="sale.allows_delivery && sale.allows_pickup" v-model="mode" label="Comment ?" :options="[{ value: 'delivery', label: 'On me livre', icon: Truck }, { value: 'pickup', label: 'Je viens chercher', icon: Store }]" />
          <OrderDeliveryPlace v-if="mode === 'delivery'" v-model="form.place" v-model:price="deliveryPrice" :sale-slug="slug" :field="say" :can-pickup="sale.allows_pickup" :city-id="cityId" @pickup="mode = 'pickup'" />
          <p v-else>À {{ sale.shop.city }}. L’adresse s’affiche après le paiement.</p>
        </OrderFormStep>
        <OrderFormStep :icon="CircleUser" title="Vous" :done="hasPerson" :alarm="['customer.name', 'customer.phone'].some(say)">
          <div class="grid gap-4 sm:grid-cols-2">
            <UiInput v-model="form.name" label="Votre nom" autocomplete="name" required data-champ="customer.name" :maxlength="80" :error="say('customer.name')" />
            <UiPhoneInput v-model="form.phone" label="Votre numéro" required data-champ="customer.phone" :error="say('customer.phone')" />
          </div>
          <UiInput v-model="form.email" label="Votre email" type="email" inputmode="email" autocomplete="email" data-champ="customer.email" optional help="Pour recevoir votre reçu et votre suivi, gratuitement." :error="say('customer.email')" />
        </OrderFormStep>
      </div>
      <!-- Téléphone : la suite du formulaire, bouton collé en bas. Ordinateur : colonne fixe à droite. -->
      <aside aria-label="Récapitulatif" class="contents lg:sticky lg:top-24 lg:block lg:max-h-[calc(100dvh-7.5rem)] lg:overflow-y-auto lg:rounded-card lg:border lg:border-line lg:bg-page">
        <div class="grid gap-4 rounded-card border border-line p-3.5 lg:border-0 lg:p-5">
          <IconTitle :icon="ReceiptText">{{ sale.shop.name }}</IconTitle>
          <ul aria-label="Mes plats" class="grid gap-4"><li v-for="line in lines" :key="line.index"><CartLine :line compact :error="order.field(`items.${line.index}.quantity`) ?? order.field(`items.${line.index}.option_ids`)" @change="setQuantity(line.index, $event)" /></li></ul>
          <div class="border-t border-line pt-4"><OrderAmounts :dishes="total" :delivery="mode === 'delivery' ? delivery : null" :awaits-place="mode === 'delivery' && delivery === null" :payment-fee="fee" /></div>
          <p class="text-help text-soft">Annulation possible jusqu’à {{ sayMoment(sale.closes_at) }}. Vous êtes remboursé, sauf les frais de paiement.</p>
          <div data-champ="accept_terms">
            <a href="/conditions-client" target="_blank" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link"><FileText :size="20" aria-hidden="true" />Lire les conditions, 1 minute</a>
            <UiChoice v-model="accepted" label="J’accepte les conditions" help="Obligatoire pour payer." class="border-b-0" />
            <p v-if="say('accept_terms')" role="alert" class="font-semibold text-error">{{ say('accept_terms') }}</p>
          </div>
        </div>
        <div class="sticky bottom-0 z-10 -mx-4 grid gap-2 border-t border-line bg-page px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:mx-0 lg:px-5">
          <UiNotice v-if="needs.summary.value" tone="error">{{ needs.summary.value }}</UiNotice>
          <UiNotice v-else-if="order.message.value" tone="error">{{ order.message.value }}</UiNotice>
          <UiButton type="submit" block :pending="order.pending.value"><Wallet :size="20" aria-hidden="true" />{{ toPay === null ? 'Payer' : `Payer ${money(toPay)}` }}</UiButton>
        </div>
      </aside>
    </form>
  </QueryState>
</template>
