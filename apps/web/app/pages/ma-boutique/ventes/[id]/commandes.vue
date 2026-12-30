<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Le jour J : ce qu'il faut cuisiner, puis à qui le remettre.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesStartCooking, useAction } from '@repas/contracts'
import { UiButton, UiChoice, UiEmpty, UiNotice, UiSegmented, money } from '@repas/ui'
import { CookingPot, HandHeart, Printer } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { data: shop } = useShop()
const { sales } = useSales()
const { query, reload } = useSaleOrders(id)
const online = useNetwork()
useOfflinePage()
const sale = computed(() => sales.data.value?.data.find((one) => one.id === id))
const view = ref<'cook' | 'hand'>('cook')
const slotId = ref('')
/** Jours de cette vente qui ont des commandes. */
const slots = computed(() => (sale.value?.slots ?? []).filter((slot) => query.data.value?.orders.some((order) => order.slot_id === slot.id)))
watch(slots, (all) => { if (!all.some((slot) => slot.id === slotId.value)) slotId.value = (all.find((slot) => Date.parse(slot.ends_at) > Date.now()) ?? all.at(-1))?.id ?? '' }, { immediate: true })

const orders = computed(() => (query.data.value?.orders ?? []).filter((order) => order.status !== 'cancelled' && (!slotId.value || order.slot_id === slotId.value)))
const running = computed(() => orders.value.filter(isRunning))
const finished = computed(() => orders.value.filter((order) => !isRunning(order)))
const couriers = computed(() => (query.data.value?.couriers ?? []).filter((courier) => orders.value.some((order) => order.courier_link_id === courier.id)))
const start = useAction(async () => { await myShopSalesStartCooking(id, { slot_id: slotId.value }); await reload() })
</script>

<template>
  <PageTitle title="Commandes" :back="`/ma-boutique/ventes/${id}`" :text="`${counted(orders.reduce((sum, order) => sum + order.items.reduce((all, item) => all + item.quantity, 0), 0))}, ${money(orders.reduce((sum, order) => sum + order.shop_amount, 0))} pour vous`" />
  <UiNotice v-if="!online" tone="wait">Pas de réseau. Voici la dernière liste reçue.</UiNotice>
  <QueryState :pending="query.isPending.value" :error="query.data.value ? null : query.error.value" @retry="query.refetch()">
    <UiEmpty v-if="!query.data.value?.orders.length" title="Pas encore de commande payée" text="Partagez votre vente pour en recevoir." :icon="CookingPot" />
    <template v-else>
      <div v-if="slots.length > 1" role="radiogroup" aria-label="Jour"><UiChoice v-for="slot in slots" :key="slot.id" v-model="slotId" type="radio" name="jour" :value="slot.id" :label="saySlot(slot)" /></div>
      <!-- Téléphone : une tâche à la fois. Grand écran : cuisine et remise côte à côte. -->
      <UiSegmented v-model="view" class="xl:hidden" label="Que voulez-vous faire ?" :options="[{ value: 'cook', label: 'Cuisiner', icon: CookingPot }, { value: 'hand', label: `Remettre (${running.length})`, icon: HandHeart }]" />
      <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 xl:grid-cols-2">
        <section aria-label="Cuisiner" class="gap-4" :class="view === 'cook' ? 'grid' : 'hidden xl:grid'">
          <IconTitle :icon="CookingPot" class="hidden xl:flex">Cuisiner</IconTitle>
          <ShopCookingList :orders="running" />
          <p v-if="!running.length">Tout est remis pour ce jour.</p>
          <UiNotice v-if="start.message.value" tone="error">{{ start.message.value }}</UiNotice>
          <UiButton v-if="running.some((order) => order.status === 'paid')" block :pending="start.pending.value" @click="start.run()"><CookingPot :size="20" aria-hidden="true" />Je commence à cuisiner</UiButton>
          <UiButton v-if="running.length" variant="secondary" block :href="`/ma-boutique/ventes/${id}/etiquettes?jour=${slotId}`"><Printer :size="20" aria-hidden="true" />Imprimer les étiquettes</UiButton>
        </section>
        <section aria-label="Remettre" class="gap-4" :class="view === 'hand' ? 'grid' : 'hidden xl:grid'">
          <IconTitle :icon="HandHeart" class="hidden xl:flex">Remettre ({{ running.length }})</IconTitle>
          <ShopCourierPanel :sale-id="id" :shop-name="shop?.name ?? ''" :orders :couriers @changed="reload" />
          <ShopOrderCard v-for="order in running" :key="order.id" :order :courier="couriers.find((courier) => courier.id === order.courier_link_id)?.name" @changed="reload" />
          <details v-if="finished.length"><summary class="min-h-12 cursor-pointer content-center font-semibold text-link">Terminées ({{ finished.length }})</summary><div class="grid gap-3"><ShopOrderCard v-for="order in finished" :key="order.id" :order @changed="reload" /></div></details>
        </section>
      </div>
    </template>
  </QueryState>
</template>
