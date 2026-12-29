<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Une vente : où elle en est, la partager, l'arrêter, la changer seulement cette semaine.
-->
<script setup lang="ts">
import { myShopSalesCancel, myShopSalesOpen, myShopSalesPause, myShopSalesSoldOutOptions, myShopSalesUpdate, myShopWeeklyPlansSkip, useAction, type MyShopSalesStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiDialog, UiDishRow, UiEmpty, UiInput, UiNotice, UiPill, showToast } from '@repas/ui'
import type { SaleValues } from '~/components/shop/SaleForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { data: shop } = useShop()
const { sales, reload } = useSales()
const sale = computed(() => sales.data.value?.data.find((one) => one.id === id))
const upcoming = computed(() => sale.value?.status === 'ready' || sale.value?.status === 'draft')
const live = computed(() => sale.value?.status === 'open' || sale.value?.status === 'paused')
const values = ref<SaleValues | null>(null)
const cancelling = ref(false)
const reason = ref('')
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
const cancel = useAction(async () => { await myShopSalesCancel(id, { reason: reason.value }); await reload(); cancelling.value = false })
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
    <template v-else>
      <UiCard class="grid gap-2">
        <UiPill class="w-fit" :tone="SALE_STATES[sale.status].tone">{{ SALE_STATES[sale.status].label }}</UiPill>
        <p v-if="upcoming">Ouvre {{ sayMoment(sale.opens_at) }}, toute seule.</p>
        <p>Commandes jusqu’à <b>{{ sayMoment(sale.closes_at) }}</b></p>
        <ul><li v-for="slot in sale.slots" :key="slot.id">{{ sale.allows_delivery ? 'Livré' : 'À retirer' }} {{ saySlot(slot) }}</li></ul>
        <p v-if="sale.cancel_reason">Raison : {{ sale.cancel_reason }}</p>
      </UiCard>
      <UiNotice v-if="problem" tone="error">{{ problem }}</UiNotice>
      <UiNotice v-if="sale.status === 'draft'" tone="wait">L’heure limite est passée avant l’ouverture. Choisissez de nouvelles dates.</UiNotice>
      <UiNotice v-else-if="upcoming && shop?.status !== 'approved'" tone="wait">Elle s’ouvrira dès que votre compte est validé.</UiNotice>
      <UiButton v-if="Object.keys(taken).length && !upcoming" :href="`/ma-boutique/ventes/${id}/commandes`" block>Voir les commandes</UiButton>
      <ShopShareSale v-if="sale.status === 'open'" :slug="sale.slug" :text="`${sale.dishes.map((dish) => dish.name).join(', ')} : commandez avant ${sayMoment(sale.closes_at)}`" />
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Plats</h2>
        <UiDishRow v-for="dish in sale.dishes" :key="dish.id" :name="dish.name" :price="dish.price" :photo="dish.photo" :details="`${counted(dish.taken_quantity)} sur ${dish.max_quantity}`" />
      </section>
      <div class="grid gap-3">
        <UiButton v-if="sale.status === 'ready' && shop?.status === 'approved'" block :pending="open.pending.value" @click="open.run()">Ouvrir maintenant</UiButton>
        <UiButton v-if="sale.status === 'paused'" block :pending="open.pending.value" @click="open.run()">Reprendre les commandes</UiButton>
        <UiButton v-if="upcoming || live" :variant="sale.status === 'draft' ? 'primary' : 'secondary'" block @click="edit">{{ sale.status === 'draft' ? 'Choisir de nouvelles dates' : live ? 'Changer les plats' : 'Changer seulement cette semaine' }}</UiButton>
        <UiButton v-if="upcoming && sale.plan && sale.week_start" variant="secondary" block :pending="skip.pending.value" @click="skip.run()">Pas cette semaine</UiButton>
        <UiButton v-if="sale.status === 'open'" variant="secondary" block :pending="pause.pending.value" @click="pause.run()">Arrêter de prendre des commandes</UiButton>
      </div>
      <details v-if="live && choices.length">
        <summary class="min-h-12 cursor-pointer content-center font-semibold text-link">Un choix est épuisé</summary>
        <UiChoice v-for="choice in choices" :key="choice.id" type="switch" :label="choice.label" :help="choice.dish" :model-value="!sale.sold_out_options.includes(choice.id)" @update:model-value="soldOut.run(choice.id, !$event)" />
      </details>
      <UiButton v-if="live || (upcoming && !sale.plan)" variant="quiet" @click="cancelling = true">Annuler cette vente</UiButton>
      <UiDialog v-model:open="cancelling" title="Annuler cette vente ?" text="Elle ne se rouvre pas. Pour souffler un peu, arrêtez plutôt les commandes.">
        <UiInput v-model="reason" label="Raison, lue par vos clients" multiline :maxlength="200" :error="cancel.field('reason') ?? cancel.message.value" />
        <UiButton variant="danger" block :pending="cancel.pending.value" :disabled="reason.trim().length < 3" @click="cancel.run()">Annuler la vente</UiButton>
      </UiDialog>
    </template>
  </QueryState>
</template>
