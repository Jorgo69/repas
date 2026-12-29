<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Saisir la commande d'un client qui a écrit en privé. Le lien pour payer part chez lui.
-->
<script setup lang="ts">
import { myShopSalesOrdersStore, useAction, useSalesShow } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiCounter, UiInput, UiNotice, UiPhoneInput, UiSegmented, money, readablePhone } from '@repas/ui'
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
/** Ce qui manque encore, dit sous le bouton. */
const missing = computed(() => {
  if (!lines.value.length) return 'Ajoutez un plat.'
  if (!form.value.slot) return 'Choisissez un jour.'
  if (form.value.mode === 'delivery' && (!form.value.place.description.trim() || deliveryPrice.value === null)) return 'Dites où livrer.'
  return form.value.name.trim().length < 2 || !form.value.phone ? 'Donnez son nom et son numéro.' : null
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
    <form v-else-if="sale" class="grid gap-7" @submit.prevent="save.run()">
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Ses plats</h2>
        <UiCard v-for="line in lines" :key="line.index" class="grid gap-2">
          <div class="flex justify-between gap-3"><b>{{ line.dish.name }}</b><b class="tabular-nums">{{ money(line.price) }}</b></div>
          <p v-if="line.options.length" class="text-soft">{{ line.options.map((option) => option.name).join(', ') }}</p>
          <UiCounter :model-value="line.item.quantity" :label="`Quantité de ${line.dish.name}`" :min="0" :max="Math.min(line.dish.left, line.dish.max_per_customer ?? 100)" @update:model-value="setQuantity(line.index, $event ?? 0)" />
          <p v-if="save.field(`items.${line.index}.quantity`)" class="font-semibold text-error">{{ save.field(`items.${line.index}.quantity`) }}</p>
        </UiCard>
        <div v-for="dish in sale.dishes" :key="dish.id" class="flex items-center justify-between gap-3 border-b border-line pb-3"><p><b>{{ dish.name }}</b><br /><span class="text-soft">{{ money(dish.price) }}</span></p><UiButton v-if="dish.left" variant="secondary" :label="`Ajouter ${dish.name}`" @click="composing = dish">Ajouter</UiButton><span v-else class="text-soft">Épuisé</span></div>
      </section>
      <section class="grid gap-3"><h2 class="text-sub font-bold">Quand ?</h2><div role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="form.slot" type="radio" name="jour" :value="slot.id" :label="saySlot(slot)" /></div></section>
      <section class="grid gap-4">
        <h2 class="text-sub font-bold">{{ form.mode === 'delivery' ? 'Livraison' : 'Retrait' }}</h2>
        <UiSegmented v-if="sale.allows_delivery && sale.allows_pickup" v-model="form.mode" label="Comment ?" :options="[{ value: 'delivery', label: 'Je le livre' }, { value: 'pickup', label: 'Il vient' }]" />
        <OrderDeliveryPlace v-if="form.mode === 'delivery'" v-model="form.place" v-model:price="deliveryPrice" by-shop :sale-slug="slug" :field="save.field" :can-pickup="sale.allows_pickup" />
      </section>
      <section class="grid gap-4">
        <h2 class="text-sub font-bold">Votre client</h2>
        <UiInput v-model="form.name" label="Son nom" :maxlength="80" :error="save.field('customer.name')" />
        <UiPhoneInput v-model="form.phone" label="Son numéro" :error="save.field('customer.phone')" />
        <UiInput v-model="form.email" label="Son email" type="email" optional help="Sans email, le lien part par SMS." :error="save.field('customer.email')" />
      </section>
      <div class="grid gap-2">
        <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="save.pending.value" :disabled="Boolean(missing)">Envoyer le lien pour payer</UiButton>
        <p v-if="missing" class="text-center text-help text-soft">{{ missing }}</p>
      </div>
    </form>
    <OrderComposeDish :dish="composing" @close="composing = null" @add="add" />
  </QueryState>
</template>
