<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Nouvelle vente : chaque semaine, déjà remplie avec les habitudes, ou juste une fois.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesStore, myShopWeeklyPlansStore, type MyShopSalesStoreBody, type MyShopWeeklyPlansStoreBody } from '@repas/contracts'
import { UiSegmented, showToast, type DayRole } from '@repas/ui'
import { CalendarDays, Repeat } from '@lucide/vue'
import type { PlanValues } from '~/components/shop/PlanForm.vue'
import type { SaleValues } from '~/components/shop/SaleForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { reload } = useSales()
const WEEK: DayRole[] = ['order', 'order', 'order', 'order', 'order', 'delivery', 'delivery']
const { form, clear } = useDraft('vente', {
  kind: 'week' as 'week' | 'once',
  plan: { name: 'Ma semaine', days: WEEK, opens_time: '06:00', closes_time: '18:00', starts_time: '12:00', ends_time: '15:00', allows_pickup: true, allows_delivery: true, dishes: [] } as PlanValues,
  sale: { opens: null, closes: { date: '', time: '18:00' }, slots: [{ date: '', from: '12:00', to: '15:00' }], allows_pickup: true, allows_delivery: true, dishes: [] } as SaleValues,
})

/** Après l'enregistrement : la liste, où la vente attend. */
async function done(): Promise<void> {
  clear()
  await reload()
  showToast({ text: 'Votre vente est prête' })
  await navigateTo('/ma-boutique/ventes')
}
/** Enregistre la semaine type. */
async function savePlan(body: MyShopWeeklyPlansStoreBody): Promise<void> { await myShopWeeklyPlansStore(body); await done() }
/** Enregistre la vente unique. */
async function saveSale(body: MyShopSalesStoreBody): Promise<void> { await myShopSalesStore(body); await done() }
</script>

<template>
  <PageTitle title="Nouvelle vente" back="/ma-boutique/ventes" />
  <UiSegmented v-model="form.kind" class="lg:max-w-md" label="Rythme" :options="[{ value: 'week', label: 'Chaque semaine', icon: Repeat }, { value: 'once', label: 'Juste une fois', icon: CalendarDays }]" />
  <ShopPlanForm v-if="form.kind === 'week'" v-model="form.plan" :submit="savePlan" label="Enregistrer ma semaine" />
  <ShopSaleForm v-else v-model="form.sale" :submit="saveSale" label="Enregistrer cette vente" />
</template>
