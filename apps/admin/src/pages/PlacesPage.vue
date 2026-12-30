<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Villes ouvertes, prix de livraison modèles et repères connus.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { teamCitiesStore, teamCitiesTiers, teamCitiesUpdate, teamLandmarksStore, teamLandmarksUpdate, useAction, useTeamCitiesIndex, useTeamLandmarksIndex } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiInput, UiMoneyInput, UiNotice, UiSelect, showToast } from '@repas/ui'
import { computed, reactive, ref, watch } from 'vue'
import QueryState from '../components/QueryState.vue'

const { data, isPending, error, refetch } = useTeamCitiesIndex()
const cityId = ref('')
const city = computed(() => data.value?.data.find((one) => one.id === cityId.value))
const newCity = ref('')
const tiers = ref<{ km: string; price: number | null }[]>([])
const search = ref('')
const landmarks = useTeamLandmarksIndex(computed(() => ({ city_id: cityId.value || undefined, q: search.value || undefined })))
const landmark = reactive({ name: '', position: '' })

watch(data, (value) => { cityId.value ||= value?.data[0]?.id ?? '' }, { immediate: true })
watch(city, (value) => { tiers.value = (value?.tiers ?? []).map((tier) => ({ km: String(tier.max_distance_m / 1000).replace('.', ','), price: tier.price })) }, { immediate: true })

const addCity = useAction(async () => {
  // Fermée au départ : on l'ouvre quand ses prix et ses repères sont prêts
  const { id } = await teamCitiesStore({ name: newCity.value, is_open: false })
  await refetch()
  cityId.value = id
  newCity.value = ''
})
const openCity = useAction(async (isOpen: boolean) => { await teamCitiesUpdate(cityId.value, { is_open: isOpen }); await refetch() })
const saveTiers = useAction(async () => {
  await teamCitiesTiers(cityId.value, { tiers: tiers.value.map((tier) => ({ max_distance_m: Math.round(Number(tier.km.replace(',', '.')) * 1000), price: tier.price ?? 0 })) })
  await refetch()
  showToast({ text: 'Prix enregistrés' })
})
const addLandmark = useAction(async () => {
  // « 6.3733, 2.4106 », comme le copie Google Maps
  const [latitude, longitude] = landmark.position.split(',').map(Number)
  await teamLandmarksStore({ city_id: cityId.value, name: landmark.name, latitude: latitude!, longitude: longitude! })
  await landmarks.refetch()
  Object.assign(landmark, { name: '', position: '' })
  showToast({ text: 'Repère ajouté' })
})
const toggle = useAction(async (id: string, isActive: boolean) => { await teamLandmarksUpdate(id, { is_active: isActive }); await landmarks.refetch() })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div class="flex flex-wrap items-end gap-4">
      <UiSelect v-model="cityId" label="Ville" :options="(data?.data ?? []).map((one) => ({ value: one.id, label: one.name, help: one.is_open ? undefined : 'Fermée' }))" />
      <form class="flex items-end gap-3" @submit.prevent="addCity.run()"><UiInput v-model="newCity" label="Nouvelle ville" :maxlength="60" :error="addCity.field('name')" /><UiButton type="submit" variant="secondary" :pending="addCity.pending.value">Ajouter</UiButton></form>
    </div>
    <div v-if="city" class="grid items-start gap-5 xl:grid-cols-2">
      <UiCard class="grid gap-4">
        <UiChoice type="switch" label="Ouverte aux boutiques" :model-value="city.is_open" @update:model-value="openCity.run(Boolean($event))" />
        <h2 class="text-sub font-bold">Prix de livraison modèles</h2>
        <p class="text-help text-soft">Chaque vendeuse peut mettre les siens. Les commandes payées gardent leur prix.</p>
        <form class="grid gap-3" @submit.prevent="saveTiers.run()">
          <div v-for="(tier, i) in tiers" :key="i" class="grid grid-cols-[1fr_1fr_auto] items-end gap-2">
            <UiInput v-model="tier.km" :label="`Jusqu’à, ligne ${i + 1}`" inputmode="decimal" only="decimal" :error="saveTiers.field(`tiers.${i}.max_distance_m`)"><template #after>km</template></UiInput>
            <UiMoneyInput v-model="tier.price" :label="`Prix, ligne ${i + 1}`" :error="saveTiers.field(`tiers.${i}.price`)" />
            <UiButton variant="quiet" :label="`Enlever la ligne ${i + 1}`" @click="tiers.splice(i, 1)">Enlever</UiButton>
          </div>
          <UiButton variant="secondary" @click="tiers.push({ km: '', price: null })">Ajouter une distance</UiButton>
          <UiNotice v-if="saveTiers.message.value" tone="error">{{ saveTiers.message.value }}</UiNotice>
          <UiButton type="submit" :pending="saveTiers.pending.value">Enregistrer les prix</UiButton>
        </form>
      </UiCard>
      <UiCard class="grid gap-4">
        <h2 class="text-sub font-bold">Repères</h2>
        <form class="grid gap-3" @submit.prevent="addLandmark.run()">
          <UiInput v-model="landmark.name" label="Nom du repère" :maxlength="100" :error="addLandmark.field('name')" />
          <UiInput v-model="landmark.position" label="Position" help="Copiée d’une carte : 6.3733, 2.4106" :error="addLandmark.field('latitude') ?? addLandmark.field('longitude')" />
          <UiButton type="submit" variant="secondary" :pending="addLandmark.pending.value">Ajouter le repère</UiButton>
        </form>
        <UiInput v-model.lazy="search" label="Chercher un repère" type="search" />
        <ul><li v-for="one in landmarks.data.value?.data" :key="one.id" class="flex items-center justify-between gap-3 border-b border-line"><span :class="!one.is_active && 'text-soft line-through'">{{ one.name }}</span><UiButton variant="quiet" :label="`${one.is_active ? 'Masquer' : 'Montrer'} ${one.name}`" :action="() => toggle.run(one.id, !one.is_active)">{{ one.is_active ? 'Masquer' : 'Montrer' }}</UiButton></li></ul>
      </UiCard>
    </div>
  </QueryState>
</template>
