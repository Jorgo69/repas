<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Vente unique, ou changement seulement cette semaine : vraies dates, heure limite et créneaux.
-->
<script setup lang="ts">
import { useAction, type MyShopSalesStoreBody } from '@repas/contracts'
import { UiButton, UiInput, UiNotice } from '@repas/ui'
import { Trash2 } from '@lucide/vue'
import type { SaleLine } from './SaleDishes.vue'

export interface SaleValues { opens: { date: string; time: string } | null; closes: { date: string; time: string }; slots: { date: string; from: string; to: string }[]; allows_pickup: boolean; allows_delivery: boolean; dishes: SaleLine[] }
const props = defineProps<{ submit: (sale: MyShopSalesStoreBody) => Promise<unknown>; label: string; dishesOnly?: boolean; taken?: Record<string, number> }>()
const sale = defineModel<SaleValues>({ required: true })

const save = useAction(async () => {
  const { opens, closes, slots, ...values } = sale.value
  await props.submit({
    ...values, opens_at: opens ? fromLocal(opens.date, opens.time) : null, closes_at: fromLocal(closes.date, closes.time),
    slots: slots.map((slot) => ({ starts_at: fromLocal(slot.date, slot.from), ends_at: fromLocal(slot.date, slot.to) })),
  })
})
const complete = computed(() => props.dishesOnly || (sale.value.closes.date && sale.value.closes.time && sale.value.slots.every((slot) => slot.date && slot.from && slot.to)))
</script>

<template>
  <form class="grid gap-7" @submit.prevent="save.run()">
    <section class="grid gap-3">
      <h2 class="text-sub font-bold">Quels plats, et combien ?</h2>
      <ShopSaleDishes v-model="sale.dishes" :field="save.field" :taken />
      <UiNotice v-if="save.field('dishes')" tone="error">{{ sale.dishes.length ? save.field('dishes') : 'Choisissez au moins un plat.' }}</UiNotice>
    </section>
    <template v-if="!dishesOnly">
      <section class="grid gap-3">
        <h2 class="text-sub font-bold">Commandes jusqu’à quand ?</h2>
        <div class="grid grid-cols-2 gap-3"><UiInput v-model="sale.closes.date" label="Jour limite" type="date" :error="save.field('closes_at')" /><UiInput v-model="sale.closes.time" label="Heure limite" type="time" /></div>
      </section>
      <section class="grid gap-4">
        <h2 class="text-sub font-bold">Quand le client reçoit-il son plat ?</h2>
        <ShopHandoverChoice v-model:pickup="sale.allows_pickup" v-model:delivery="sale.allows_delivery" :field="save.field" />
        <fieldset v-for="(slot, i) in sale.slots" :key="i" class="grid gap-3 rounded-card border border-line p-3.5">
          <legend class="sr-only">Créneau {{ i + 1 }}</legend>
          <div class="grid grid-cols-[1fr_auto] items-end gap-2"><UiInput v-model="slot.date" label="Jour" type="date" :error="save.field(`slots.${i}.starts_at`)" /><UiButton variant="quiet" icon :label="`Enlever le créneau ${i + 1}`" :disabled="sale.slots.length === 1" @click="sale.slots.splice(i, 1)"><Trash2 :size="20" aria-hidden="true" /></UiButton></div>
          <div class="grid grid-cols-2 gap-3"><UiInput v-model="slot.from" label="De" type="time" /><UiInput v-model="slot.to" label="À" type="time" :error="save.field(`slots.${i}.ends_at`)" /></div>
        </fieldset>
        <UiButton variant="secondary" :disabled="sale.slots.length >= 14" @click="sale.slots.push({ date: '', from: '12:00', to: '15:00' })">Ajouter un jour</UiButton>
      </section>
    </template>
    <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="save.pending.value" :disabled="!complete">{{ label }}</UiButton>
  </form>
</template>
