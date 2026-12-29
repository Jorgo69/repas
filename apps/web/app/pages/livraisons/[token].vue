<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Page du livreur, par son lien : ses livraisons du jour, même sans réseau.
-->
<script setup lang="ts">
import { ApiError, courierAct, courierPositionRequest, courierProblem, errorMessage, useAction, useCourierShow, type CourierShow200 } from '@repas/contracts'
import { UiEmpty, UiNotice, showToast } from '@repas/ui'
import { Bike } from '@lucide/vue'
import type { Delivery } from '~/components/courier/DeliveryCard.vue'

interface Waiting { id: string; name: string; action: 'start' | 'handover' | 'absent'; code: string | null }
definePageMeta({ layout: 'simple' })
const token = String(useRoute().params.token)
useSeoMeta({ title: 'Mes livraisons', robots: 'noindex, nofollow', referrer: 'no-referrer' })
const name = `livraisons:${token.slice(0, 12)}`
const { data, isPending, error, refetch } = useCourierShow(token, { query: { initialData: readKept<CourierShow200>(name), initialDataUpdatedAt: 0, refetchInterval: 30_000 } })
const online = useNetwork()
useOfflinePage()
const isOver = computed(() => error.value instanceof ApiError && [404, 410].includes(error.value.status))
// Lien éteint : les adresses et les numéros quittent le téléphone
watch([data, isOver], () => keep(name, isOver.value ? null : data.value))

const refusals = ref<string[]>([])
const { waiting, cut, add } = useWaiting<Waiting>(`attente-${name}`, async ({ id, action, code }) => { await courierAct(token, id, action, { code }); await refetch() }, (action, problem) => {
  refusals.value.push(`${action.name} : ${errorMessage(problem)}`)
})

const AFTER = { start: 'on_the_way', handover: 'delivered', absent: 'customer_absent' } as const
/** Ce que le livreur a fait compte tout de suite, même pas encore envoyé. */
const deliveries = computed(() => (data.value?.deliveries ?? []).map((delivery) => {
  const last = waiting.value.findLast((action) => action.id === delivery.id)
  return { delivery: last ? { ...delivery, status: AFTER[last.action] } : delivery, waiting: Boolean(last) }
}))
const isDone = ({ delivery }: { delivery: Delivery }): boolean => ['delivered', 'customer_absent'].includes(delivery.status)
const left = computed(() => deliveries.value.filter((one) => !isDone(one)))
const done = computed(() => deliveries.value.filter(isDone))

const position = useAction(async (delivery: Delivery) => { await courierPositionRequest(token, delivery.id); showToast({ text: `Message envoyé à ${delivery.name}` }) })
const problem = useAction(async (delivery: Delivery, kind: 'not_found' | 'accident' | 'other') => { await courierProblem(token, delivery.id, { kind }); await refetch(); showToast({ text: 'La vendeuse est prévenue' }) })
</script>

<template>
  <UiEmpty v-if="isOver" title="Ce lien est terminé" text="Demandez un nouveau lien à la vendeuse." :icon="Bike" />
  <QueryState v-else :pending="isPending" :error="data ? null : error" @retry="refetch()">
    <template v-if="data">
      <header class="grid gap-1"><h1 class="text-title font-bold">{{ done.length }} sur {{ deliveries.length }} livrées</h1><p class="text-soft">{{ data.courier_name }}, pour {{ data.shop_name }}</p></header>
      <UiNotice v-if="!online || cut" tone="wait">Pas de réseau. Continuez : tout partira seul à son retour.</UiNotice>
      <UiNotice v-for="(text, i) in refusals" :key="i" tone="error">{{ text }} <button type="button" class="min-h-12 font-semibold underline" @click="refusals.splice(i, 1)">J’ai compris</button></UiNotice>
      <UiNotice v-if="position.message.value ?? problem.message.value" tone="error">{{ position.message.value ?? problem.message.value }}</UiNotice>
      <template v-for="slot in data.slots" :key="slot.id">
        <section v-if="left.some((one) => one.delivery.slot_id === slot.id)" class="grid gap-3">
          <h2 class="font-bold first-letter:uppercase">{{ saySlot(slot) }}</h2>
          <CourierDeliveryCard v-for="one in left.filter(({ delivery }) => delivery.slot_id === slot.id)" :key="one.delivery.id" v-bind="one" @act="(action, code) => add({ id: one.delivery.id, name: one.delivery.name, action, code: code ?? null })" @position="position.run(one.delivery)" @problem="problem.run(one.delivery, $event)" />
        </section>
      </template>
      <UiEmpty v-if="!left.length" title="Tout est livré" text="Merci. Les adresses sont effacées." :icon="Bike" />
      <section v-if="done.length && left.length" class="grid gap-3"><h2 class="font-bold">Terminées</h2><CourierDeliveryCard v-for="one in done" :key="one.delivery.id" v-bind="one" /></section>
    </template>
  </QueryState>
</template>
