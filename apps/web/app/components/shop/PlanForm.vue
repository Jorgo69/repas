<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: La semaine type en trois questions : quels plats, quand on commande, quand on reçoit (décision 18).
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { useAction, type MyShopWeeklyPlansStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, UiWeekBand, type DayRole } from '@repas/ui'
import { CalendarDays, Truck, UtensilsCrossed } from '@lucide/vue'
import type { SaleLine } from './SaleDishes.vue'

export interface PlanValues { name: string; days: DayRole[]; opens_time: string; closes_time: string; starts_time: string; ends_time: string; allows_pickup: boolean; allows_delivery: boolean; dishes: SaleLine[] }
const props = defineProps<{ submit: (plan: MyShopWeeklyPlansStoreBody) => Promise<unknown>; label: string }>()
const plan = defineModel<PlanValues>({ required: true })
const week = computed(() => readWeek(plan.value.days))
const wrong = ref<string | null>(null)

const save = useAction(async () => {
  wrong.value = typeof week.value === 'string' ? week.value : null
  if (typeof week.value === 'string') return
  const { deliveries, ...days } = week.value
  const { name, opens_time, closes_time, starts_time, ends_time, allows_pickup, allows_delivery, dishes } = plan.value
  await props.submit({ name, opens_time, closes_time, allows_pickup, allows_delivery, dishes, ...days, slots: deliveries.map((day) => ({ days_after_closing: day, starts_time, ends_time })) })
})
/** Première erreur sur un créneau : tous partagent les mêmes heures. */
const slotError = computed(() => [0, 1, 2, 3, 4, 5, 6].map((i) => save.field(`slots.${i}.starts_at`) ?? save.field(`slots.${i}.ends_at`)).find(Boolean) ?? null)
</script>

<template>
  <form class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-2 xl:gap-6" @submit.prevent="save.run()">
    <section class="grid gap-3">
      <IconTitle :icon="UtensilsCrossed">1. Quels plats, et combien ?</IconTitle>
      <ShopSaleDishes v-model="plan.dishes" :field="save.field" />
      <UiNotice v-if="save.field('dishes')" tone="error">Choisissez au moins un plat.</UiNotice>
    </section>
    <div class="grid gap-5">
      <UiCard class="grid gap-4 lg:p-5">
        <IconTitle :icon="CalendarDays">2. Quels jours ?</IconTitle>
        <p class="text-soft">Touchez un jour pour le changer.</p>
        <UiWeekBand v-model="plan.days" />
        <UiNotice v-if="wrong && typeof week === 'string'" tone="error">{{ week }}</UiNotice>
        <div class="grid grid-cols-2 gap-3">
          <UiInput v-model="plan.opens_time" label="Ouvre à" type="time" :error="save.field('opens_time')" />
          <UiInput v-model="plan.closes_time" label="Ferme à" type="time" :error="save.field('closes_time')" />
        </div>
      </UiCard>
      <UiCard class="grid gap-4 lg:p-5">
        <IconTitle :icon="Truck">3. Comment le client reçoit-il son plat ?</IconTitle>
        <ShopHandoverChoice v-model:pickup="plan.allows_pickup" v-model:delivery="plan.allows_delivery" :field="save.field" />
        <div class="grid grid-cols-2 gap-3">
          <UiInput v-model="plan.starts_time" label="De" type="time" />
          <UiInput v-model="plan.ends_time" label="À" type="time" />
        </div>
        <UiNotice v-if="slotError" tone="error">{{ slotError }}</UiNotice>
      </UiCard>
      <UiInput v-model="plan.name" label="Nom, pour vous" help="Vos clients ne le voient pas." :maxlength="60" :error="save.field('name')" />
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value">{{ label }}</UiButton>
    </div>
  </form>
</template>
