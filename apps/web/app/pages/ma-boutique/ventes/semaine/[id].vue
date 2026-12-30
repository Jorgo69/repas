<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Changer sa semaine type, la mettre en pause, reprendre une semaine sautée.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopWeeklyPlansPause, myShopWeeklyPlansResume, myShopWeeklyPlansUnskip, myShopWeeklyPlansUpdate, useAction, type MyShopWeeklyPlansStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiEmpty, UiInput, UiNotice, showToast } from '@repas/ui'
import { Pause } from '@lucide/vue'
import type { PlanValues } from '~/components/shop/PlanForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { plans, reload } = useSales()
const plan = computed(() => plans.data.value?.data.find((one) => one.id === id))
const values = ref<PlanValues | null>(null)
const pausing = ref(false)
const until = ref('')

watch(plan, (one) => {
  if (!one || values.value) return
  const { slots, dishes, name, opens_time, closes_time, allows_pickup, allows_delivery } = one
  values.value = { name, opens_time, closes_time, allows_pickup, allows_delivery, days: writeWeek(one), starts_time: slots[0]?.starts_time ?? '12:00', ends_time: slots[0]?.ends_time ?? '15:00', dishes: dishes.map((line) => ({ ...line })) }
}, { immediate: true })

/** Enregistre pour toutes les prochaines semaines. */
async function submit(body: MyShopWeeklyPlansStoreBody): Promise<void> {
  await myShopWeeklyPlansUpdate(id, body)
  await reload()
  showToast({ text: 'Semaine enregistrée' })
  await navigateTo('/ma-boutique/ventes')
}
const pause = useAction(async () => { await myShopWeeklyPlansPause(id, { until: until.value || null }); await reload(); pausing.value = false })
const resume = useAction(async () => { await myShopWeeklyPlansResume(id); await reload(); showToast({ text: 'C’est reparti' }) })
const unskip = useAction(async (week: string) => { await myShopWeeklyPlansUnskip(id, week); await reload() })
</script>

<template>
  <PageTitle :title="plan?.name ?? 'Ma semaine'" back="/ma-boutique/ventes" text="Vaut pour les prochaines ventes. Une vente déjà ouverte ne change pas." />
  <QueryState :pending="plans.isPending.value" :error="plans.error.value" @retry="plans.refetch()">
    <UiEmpty v-if="!plan || !values" title="Cette semaine n’existe pas" />
    <template v-else>
      <UiCard v-if="plan.status === 'paused'" class="grid gap-3"><b>En pause{{ plan.paused_until ? ` jusqu’au ${sayDay(plan.paused_until)}` : '' }}</b><UiButton :pending="resume.pending.value" @click="resume.run()">Reprendre maintenant</UiButton></UiCard>
      <UiCard v-for="week in plan.skips" :key="week" class="flex items-center justify-between gap-3"><span>Semaine du {{ sayDay(week) }} : pas de vente</span><UiButton variant="quiet" :action="() => unskip.run(week)">Reprendre</UiButton></UiCard>
      <ShopPlanForm v-model="values" :submit label="Enregistrer pour toutes les semaines" />
      <UiButton v-if="plan.status === 'active'" variant="quiet" class="w-fit justify-self-center" @click="pausing = true"><Pause :size="20" aria-hidden="true" />Mettre en pause</UiButton>
      <UiDialog v-model:open="pausing" title="Mettre en pause" text="Rien ne s’ouvre avant votre retour. Une vente déjà ouverte continue.">
        <UiInput v-model="until" label="Reprendre le" type="date" optional help="Vide : vous reprenez quand vous voulez." :error="pause.field('until')" />
        <UiNotice v-if="pause.message.value && !pause.field('until')" tone="error">{{ pause.message.value }}</UiNotice>
        <UiButton block :pending="pause.pending.value" @click="pause.run()">Mettre en pause</UiButton>
      </UiDialog>
    </template>
  </QueryState>
</template>
