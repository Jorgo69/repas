<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Une vente : où elle en est, la partager, l'arrêter, la changer seulement cette semaine.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesOpen, myShopSalesPause, myShopSalesSoldOutOptions, myShopSalesUpdate, myShopWeeklyPlansSkip, useAction, type MyShopSalesStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiDishRow, UiEmpty, UiNotice, UiPill, showToast } from '@repas/ui'
import { CalendarX, Clock, CookingPot, DoorOpen, MessageCircle, Pause, Pencil, Play, Share2, SlidersHorizontal, SquarePen, Store, Truck, UtensilsCrossed } from '@lucide/vue'
import type { SaleValues } from '~/components/shop/SaleForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { data: shop } = useShop()
const { sales, reload } = useSales()
const sale = computed(() => sales.data.value?.data.find((one) => one.id === id))
const upcoming = computed(() => sale.value?.status === 'ready' || sale.value?.status === 'draft')
const live = computed(() => sale.value?.status === 'open' || sale.value?.status === 'paused')
const values = ref<SaleValues | null>(null)
// Un jour passé ou déjà déplacé ne se change plus
const movable = computed(() => (sale.value?.slots ?? []).filter((slot) => !slot.is_closed && new Date(slot.starts_at) > new Date()))
const taken = computed(() => Object.fromEntries((sale.value?.dishes ?? []).filter((dish) => dish.taken_quantity).map((dish) => [dish.dish_id, dish.taken_quantity])))
const choices = computed(() => (sale.value?.dishes ?? []).flatMap((dish) => dish.option_groups.flatMap((group) => group.options.map((option) => ({ id: option.id, label: option.name, dish: dish.name })))))

const open = useAction(async () => { await myShopSalesOpen(id); await reload() })
const pause = useAction(async () => { await myShopSalesPause(id); await reload() })
const skip = useAction(async () => {
  await myShopWeeklyPlansSkip(sale.value!.plan!.id, { week_start: sale.value!.week_start! })
  await navigateTo('/ma-boutique/ventes')
  await reload()
  showToast({ text: 'Pas de vente cette semaine. La suivante reprend seule.' })
})
const soldOut = useAction(async (option: string, out: boolean) => {
  const now = sale.value!.sold_out_options
  await myShopSalesSoldOutOptions(id, { option_ids: out ? [...now, option] : now.filter((one) => one !== option) })
  await reload()
})
const problem = computed(() => [open, pause, skip, soldOut].map((action) => action.message.value).find(Boolean))

/** Remplit le formulaire avec la vente telle qu'elle est. */
function edit(): void {
  const now = sale.value!
  values.value = {
    opens: toLocal(now.opens_at), closes: toLocal(now.closes_at), allows_pickup: now.allows_pickup, allows_delivery: now.allows_delivery,
    slots: now.slots.map((slot) => ({ date: toLocal(slot.starts_at).date, from: toLocal(slot.starts_at).time, to: toLocal(slot.ends_at).time })),
    dishes: now.dishes.map(({ dish_id, price, max_quantity, max_per_customer }) => ({ dish_id, price, max_quantity, max_per_customer })),
  }
}
/** Enregistre cette vente seulement. Déjà ouverte : les plats seuls partent. */
async function submit(body: MyShopSalesStoreBody): Promise<void> {
  await myShopSalesUpdate(id, live.value ? { dishes: body.dishes } : body)
  await reload()
  values.value = null
  showToast({ text: 'Vente enregistrée' })
}
</script>

<template>
  <PageTitle title="Ma vente" back="/ma-boutique/ventes" />
  <QueryState :pending="sales.isPending.value" :error="sales.error.value" @retry="sales.refetch()">
    <UiEmpty v-if="!sale" title="Cette vente n’existe plus" />
    <template v-else-if="values">
      <h2 class="text-sub font-bold">Seulement cette semaine</h2>
      <ShopSaleForm v-model="values" :submit label="Enregistrer" :dishes-only="live" :taken />
      <UiButton variant="quiet" @click="values = null">Ne rien changer</UiButton>
    </template>
    <div v-else class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem] xl:gap-6">
      <div class="grid gap-5">
        <UiCard class="grid gap-2 lg:p-5">
          <UiPill class="w-fit" :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill>
          <IconLine v-if="upcoming" :icon="DoorOpen">Ouvre {{ sayMoment(sale.opens_at) }}, toute seule.</IconLine>
          <IconLine :icon="Clock">Commandes jusqu’à <b>{{ sayMoment(sale.closes_at) }}</b></IconLine>
          <ul class="grid gap-2"><li v-for="slot in sale.slots" :key="slot.id"><IconLine :icon="sale.allows_delivery ? Truck : Store">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ saySlot(slot) }}<span v-if="slot.is_closed" class="text-soft">, déplacé</span></IconLine></li></ul>
          <IconLine v-if="sale.cancel_reason" :icon="MessageCircle">Raison : {{ sale.cancel_reason }}</IconLine>
        </UiCard>
        <UiNotice v-if="problem" tone="error">{{ problem }}</UiNotice>
        <UiNotice v-if="sale.status === 'draft'" tone="wait">L’heure limite est passée avant l’ouverture. Choisissez de nouvelles dates.</UiNotice>
        <UiNotice v-else-if="upcoming && shop?.status !== 'approved'" tone="wait">Elle s’ouvrira dès que votre compte est validé.</UiNotice>
        <div v-if="sale.status === 'open' || (Object.keys(taken).length && !upcoming)" class="grid gap-3 lg:auto-cols-fr lg:grid-flow-col">
          <UiButton v-if="Object.keys(taken).length && !upcoming" :href="`/ma-boutique/ventes/${id}/commandes`" block><CookingPot :size="20" aria-hidden="true" />Voir les commandes</UiButton>
          <UiButton v-if="sale.status === 'open'" variant="secondary" :href="`/ma-boutique/ventes/${id}/saisir`" block><SquarePen :size="20" class="shrink-0" aria-hidden="true" />Saisir une commande reçue en privé</UiButton>
        </div>
        <UiCard v-if="sale.status === 'open'" class="grid gap-3 lg:p-5"><IconTitle :icon="Share2">Partager</IconTitle><ShopShareSale :slug="sale.slug" :text="`${sale.dishes.map((dish) => dish.name).join(', ')} : commandez avant ${sayMoment(sale.closes_at)}`" /></UiCard>
        <section class="grid gap-3">
          <IconTitle :icon="UtensilsCrossed">Plats</IconTitle>
          <UiDishRow v-for="dish in sale.dishes" :key="dish.id" :name="dish.name" :price="dish.price" :photo="dish.photo" :details="`${counted(dish.taken_quantity)} sur ${dish.max_quantity}`" />
        </section>
      </div>
      <section v-if="!['done', 'cancelled'].includes(sale.status)" aria-label="Gérer cette vente" class="grid gap-3 xl:sticky xl:top-8 xl:rounded-card xl:border xl:border-line xl:p-5">
        <IconTitle :icon="SlidersHorizontal">Gérer cette vente</IconTitle>
        <UiButton v-if="sale.status === 'ready' && shop?.status === 'approved'" block :pending="open.pending.value" @click="open.run()"><DoorOpen :size="20" aria-hidden="true" />Ouvrir maintenant</UiButton>
        <UiButton v-if="sale.status === 'paused'" block :pending="open.pending.value" @click="open.run()"><Play :size="20" aria-hidden="true" />Reprendre les commandes</UiButton>
        <UiButton v-if="upcoming || live" :variant="sale.status === 'draft' ? 'primary' : 'secondary'" block @click="edit"><Pencil :size="20" class="shrink-0" aria-hidden="true" />{{ sale.status === 'draft' ? 'Choisir de nouvelles dates' : live ? 'Changer les plats' : 'Changer seulement cette semaine' }}</UiButton>
        <UiButton v-if="upcoming && sale.plan && sale.week_start" variant="secondary" block :pending="skip.pending.value" @click="skip.run()"><CalendarX :size="20" aria-hidden="true" />Pas cette semaine</UiButton>
        <UiButton v-if="sale.status === 'open'" variant="secondary" block :pending="pause.pending.value" @click="pause.run()"><Pause :size="20" class="shrink-0" aria-hidden="true" />Arrêter de prendre des commandes</UiButton>
        <ShopMoveSlot v-if="(live || sale.status === 'closed') && movable.length" :sale-id="id" :slots="movable" :refresh="reload" />
        <details v-if="live && choices.length">
          <summary class="min-h-12 cursor-pointer content-center font-semibold text-link">Un choix est épuisé</summary>
          <UiChoice v-for="choice in choices" :key="choice.id" type="switch" :label="choice.label" :help="choice.dish" :model-value="!sale.sold_out_options.includes(choice.id)" @update:model-value="soldOut.run(choice.id, !$event)" />
        </details>
        <ShopCancelSale v-if="live || sale.status === 'closed' || (upcoming && !sale.plan)" :sale-id="id" :refresh="reload" />
      </section>
    </div>
  </QueryState>
</template>
