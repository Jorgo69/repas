<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 15:49
  @ Description: Lieux qui manquent : proposés par des vendeuses ou cherchés par des clients. On ajoute ou on écarte.
-->
<script setup lang="ts">
import { teamLandmarkRequestsDecide, useAction, useTeamLandmarkRequestsIndex, type TeamLandmarkRequestsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiInput, UiNotice, UiPill, UiSelect, showToast } from '@repas/ui'
import { reactive, ref } from 'vue'
import { mapLink, readPosition, writePosition } from '../places'

const props = defineProps<{ cities: { id: string; name: string }[]; cityId: string }>()
const emit = defineEmits<{ added: [] }>()
const { data, refetch } = useTeamLandmarkRequestsIndex()
const chosen = ref<TeamLandmarkRequestsIndex200DataItem | null>(null)
const form = reactive({ name: '', city_id: '', position: '' })

/** Prépare l'ajout avec ce que l'on sait déjà. */
function prepare(one: TeamLandmarkRequestsIndex200DataItem): void {
  add.error.value = null
  Object.assign(form, { name: one.name, city_id: one.city_id ?? props.cityId, position: writePosition(one) })
  chosen.value = one
}
const add = useAction(async () => {
  await teamLandmarkRequestsDecide(chosen.value!.id, { accept: true, city_id: form.city_id, name: form.name.trim(), ...readPosition(form.position) })
  chosen.value = null
  await refetch()
  showToast({ text: 'Repère ajouté' })
  emit('added')
})
const refuse = useAction(async (id: string) => { await teamLandmarkRequestsDecide(id, { accept: false }); await refetch() })
const cityName = (id: string | null) => props.cities.find((one) => one.id === id)?.name
</script>

<template>
  <UiCard v-if="data?.data.length" class="grid gap-3">
    <h2 class="text-sub font-bold">Lieux qui manquent</h2>
    <p class="text-help text-soft">Vérifiez la position sur une carte avant d’ajouter : elle fixe le prix de la livraison.</p>
    <UiNotice v-if="refuse.message.value" tone="error">{{ refuse.message.value }}</UiNotice>
    <ul aria-label="Lieux qui manquent">
      <li v-for="one in data.data" :key="one.id" class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-2 last:border-0">
        <div class="grid gap-1">
          <p class="flex flex-wrap items-center gap-2"><b>{{ one.name }}</b><UiPill :tone="one.shop ? 'wait' : 'neutral'">{{ one.shop ? `Proposé par ${one.shop}` : `Cherché ${one.times} fois` }}</UiPill></p>
          <p v-if="one.note" class="text-soft">{{ one.note }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <a :href="mapLink(one, cityName(one.city_id))" target="_blank" rel="noopener noreferrer" class="flex min-h-12 items-center px-3 font-semibold text-link">Voir la carte</a>
          <UiButton variant="secondary" :label="`Ajouter ${one.name}`" @click="prepare(one)">Ajouter</UiButton>
          <UiButton variant="quiet" :label="`Écarter ${one.name}`" :action="() => refuse.run(one.id)">Écarter</UiButton>
        </div>
      </li>
    </ul>
    <UiDialog :open="Boolean(chosen)" title="Ajouter ce repère" @update:open="chosen = null">
      <form class="grid gap-4" @submit.prevent="add.run()">
        <UiInput v-model="form.name" label="Nom du lieu" :maxlength="100" :error="add.field('name')" />
        <UiSelect v-model="form.city_id" label="Ville du lieu" :options="cities.map((one) => ({ value: one.id, label: one.name }))" :error="add.field('city_id')" />
        <UiInput v-model="form.position" label="Position du lieu" help="Copiée d’une carte : 6.3733, 2.4106" :error="add.field('latitude') ?? add.field('longitude')" />
        <UiNotice v-if="add.message.value" tone="error">{{ add.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="add.pending.value" :disabled="!readPosition(form.position) || form.name.trim().length < 3">Ajouter aux repères</UiButton>
      </form>
    </UiDialog>
  </UiCard>
</template>
