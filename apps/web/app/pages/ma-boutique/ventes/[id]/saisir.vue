<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Saisir la commande d'un client qui a écrit en privé. Le lien pour payer part chez lui.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesOrdersStore, useAction, useConfig, useSalesShow } from '@repas/contracts'
import { UiButton, UiChoice, UiCounter, UiInput, UiNotice, UiPhoneInput, UiPhoto, UiSegmented, money, readablePhone } from '@repas/ui'
import { CalendarDays, CircleUser, Plus, ReceiptText, Send, Store, Truck, UtensilsCrossed } from '@lucide/vue'
import type { OrderPlace } from '~/components/order/DeliveryPlace.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { sales } = useSales()
const mine = computed(() => sales.data.value?.data.find((one) => one.id === id))
const slug = computed(() => mine.value?.slug ?? '')
const { data: sale, isPending, error, refetch } = useSalesShow(slug, { query: { enabled: computed(() => Boolean(slug.value)) } })
const empty = () => ({ slot: '', mode: 'delivery' as 'delivery' | 'pickup', name: '', phone: '', email: '', items: [] as CartItem[], place: { description: '', landmark: null, position: null, for_other: false, receiver_name: '', receiver_phone: '' } as OrderPlace })
const form = ref(empty())
const composing = ref<CartDish | null>(null)
const deliveryPrice = ref<number | null>(null)
const sent = ref<{ reference: string; reserved_until: string; total: number; sent_by: 'email' | 'sms'; to: string } | null>(null)
watch([sale, sent], () => {
  if (!sale.value) return
  if (sale.value.slots.length === 1) form.value.slot = sale.value.slots[0]!.id
  if (!sale.value.allows_delivery) form.value.mode = 'pickup'
  else if (!sale.value.allows_pickup) form.value.mode = 'delivery'
}, { immediate: true })
const lines = computed(() => form.value.items.flatMap((item, index) => {
  const dish = sale.value?.dishes.find((one) => one.id === item.sale_dish_id)
  return dish ? [{ index, item, dish, options: chosenOptions(dish, item.option_ids), price: unitPrice(dish, item.option_ids) * item.quantity }] : []
}))
const total = computed(() => lines.value.reduce((sum, line) => sum + line.price, 0))
const { data: config } = useConfig()
const delivery = computed(() => (form.value.mode === 'delivery' ? deliveryPrice.value : 0))
const fee = computed(() => paymentFee(total.value + (delivery.value ?? 0), config.value?.payment_fee_rate_bp ?? 0))
const hasPlace = computed(() => form.value.mode === 'pickup' || (Boolean(form.value.place.description.trim()) && deliveryPrice.value !== null))
const hasPerson = computed(() => form.value.name.trim().length >= 2 && Boolean(form.value.phone))
/** Ce qui manque encore, dit sous le bouton. */
const missing = computed(() => {
  if (!lines.value.length) return 'Ajoutez un plat.'
  if (!form.value.slot) return 'Choisissez un jour.'
  if (!hasPlace.value) return 'Dites où livrer.'
  return hasPerson.value ? null : 'Donnez son nom et son numéro.'
})

const save = useAction(async () => {
  const { slot, mode, items, name, phone, email, place } = form.value
  const made = await myShopSalesOrdersStore(id, {
    slot_id: slot, mode, items, customer: { name, phone, email: email.trim() || null },
    ...(mode === 'delivery' ? { place: { description: place.description, landmark_id: place.position ? null : (place.landmark?.id ?? null), ...place.position } } : {}),
  })
  sent.value = { ...made, to: made.sent_by === 'email' ? email.trim() : readablePhone(phone) }
  form.value = empty()
  await refetch()
})

/** Change une quantité ; à zéro, le plat s'en va. */
function setQuantity(index: number, quantity: number): void {
  if (quantity <= 0) form.value.items.splice(index, 1)
  else form.value.items[index]!.quantity = quantity
}
/** Ajoute le plat composé. */
function add(item: CartItem): void {
  form.value.items = addItem(form.value.items, item)
  composing.value = null
}
</script>

<template>
  <PageTitle title="Commande reçue en privé" :back="`/ma-boutique/ventes/${id}`" text="Votre client reçoit un lien pour payer. Ses plats sont gardés en attendant." />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="sent">
      <UiNotice tone="ok">Commande {{ sent.reference }} notée, {{ money(sent.total) }}. Lien envoyé par {{ sent.sent_by === 'email' ? 'email' : 'SMS' }} à {{ sent.to }}.</UiNotice>
      <p>Il a jusqu’à {{ sayMoment(sent.reserved_until) }} pour payer. Vous serez prévenue dès qu’il a payé.</p>
      <UiButton block @click="sent = null">Saisir une autre commande</UiButton>
      <UiButton variant="secondary" block :href="`/ma-boutique/ventes/${id}`">Revenir à ma vente</UiButton>
    </template>
    <UiNotice v-else-if="sale && sale.state !== 'open'" tone="wait">Ouvrez d’abord votre vente pour saisir une commande.</UiNotice>
    <form v-else-if="sale" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem] xl:gap-6" @submit.prevent="save.run()">
      <div class="grid gap-4">
        <OrderFormStep :icon="UtensilsCrossed" title="Ses plats" :done="Boolean(lines.length)">
          <div v-for="line in lines" :key="line.index" class="grid gap-2 rounded-control bg-block p-3.5">
            <div class="flex justify-between gap-3"><b>{{ line.dish.name }}</b><b class="tabular-nums">{{ money(line.price) }}</b></div>
            <p v-if="line.options.length" class="text-soft">{{ line.options.map((option) => option.name).join(', ') }}</p>
            <UiCounter :model-value="line.item.quantity" :label="`Quantité de ${line.dish.name}`" :min="0" :max="Math.min(line.dish.left, line.dish.max_per_customer ?? 100)" @update:model-value="setQuantity(line.index, $event ?? 0)" />
            <p v-if="save.field(`items.${line.index}.quantity`)" class="font-semibold text-error">{{ save.field(`items.${line.index}.quantity`) }}</p>
          </div>
          <div v-for="dish in sale.dishes" :key="dish.id" class="flex items-center gap-3 border-b border-line pb-3 last:border-0 last:pb-0"><span class="size-14 shrink-0 overflow-hidden rounded-control"><UiPhoto :photo="dish.photo" alt="" sizes="56px" /></span><p class="grow"><b>{{ dish.name }}</b><br /><span class="text-soft">{{ money(dish.price) }}</span></p><UiButton v-if="dish.left" variant="secondary" :label="`Ajouter ${dish.name}`" @click="composing = dish"><Plus :size="20" aria-hidden="true" />Ajouter</UiButton><span v-else class="text-soft">Épuisé</span></div>
        </OrderFormStep>
        <OrderFormStep :icon="CalendarDays" title="Quand ?" :done="Boolean(form.slot)"><div role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="form.slot" type="radio" name="jour" :value="slot.id" :label="capital(saySlot(slot))" class="last:border-b-0" /></div></OrderFormStep>
        <OrderFormStep :icon="form.mode === 'delivery' ? Truck : Store" :title="form.mode === 'delivery' ? 'Livraison' : 'Retrait'" :done="hasPlace">
          <UiSegmented v-if="sale.allows_delivery && sale.allows_pickup" v-model="form.mode" label="Comment ?" :options="[{ value: 'delivery', label: 'Je le livre', icon: Truck }, { value: 'pickup', label: 'Il vient', icon: Store }]" />
          <OrderDeliveryPlace v-if="form.mode === 'delivery'" v-model="form.place" v-model:price="deliveryPrice" by-shop :sale-slug="slug" :field="save.field" :can-pickup="sale.allows_pickup" />
        </OrderFormStep>
        <OrderFormStep :icon="CircleUser" title="Votre client" :done="hasPerson">
          <div class="grid gap-4 sm:grid-cols-2"><UiInput v-model="form.name" label="Son nom" :maxlength="80" :error="save.field('customer.name')" /><UiPhoneInput v-model="form.phone" label="Son numéro" :error="save.field('customer.phone')" /></div>
          <UiInput v-model="form.email" label="Son email" type="email" optional help="Sans email, le lien part par SMS." :error="save.field('customer.email')" />
        </OrderFormStep>
      </div>
      <aside aria-label="Récapitulatif" class="grid gap-4 rounded-card border border-line p-3.5 xl:sticky xl:top-8 xl:p-5">
        <IconTitle :icon="ReceiptText">Il paiera</IconTitle>
        <ul v-if="lines.length" class="grid gap-1"><li v-for="line in lines" :key="line.index" class="flex justify-between gap-3"><span>{{ line.item.quantity }} {{ line.dish.name }}</span><span class="tabular-nums">{{ money(line.price) }}</span></li></ul>
        <OrderAmounts :dishes="total" :delivery="form.mode === 'delivery' ? delivery : null" :awaits-place="form.mode === 'delivery' && delivery === null" :payment-fee="fee" />
        <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="save.pending.value" :disabled="Boolean(missing)"><Send :size="20" aria-hidden="true" />Envoyer le lien pour payer</UiButton>
        <p v-if="missing" class="text-center text-help text-soft">{{ missing }}</p>
      </aside>
    </form>
    <OrderComposeDish :dish="composing" @close="composing = null" @add="add" />
  </QueryState>
</template>
