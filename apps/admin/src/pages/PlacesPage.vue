<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Villes ouvertes, prix de livraison modèles et repères connus.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { teamCitiesStore, teamCitiesTiers, teamCitiesUpdate, useAction, useTeamCitiesIndex } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiInput, UiMoneyInput, UiNotice, UiSelect, showToast } from '@repas/ui'
import { computed, ref, useTemplateRef, watch } from 'vue'
import LandmarkList from '../components/LandmarkList.vue'
import LandmarkRequests from '../components/LandmarkRequests.vue'
import QueryState from '../components/QueryState.vue'

const { data, isPending, error, refetch } = useTeamCitiesIndex()
const cityId = ref('')
const city = computed(() => data.value?.data.find((one) => one.id === cityId.value))
const newCity = ref('')
const tiers = ref<{ km: string; price: number | null }[]>([])
const landmarks = useTemplateRef('landmarks')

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
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div class="flex flex-wrap items-end gap-4">
      <UiSelect v-model="cityId" label="Ville" :options="(data?.data ?? []).map((one) => ({ value: one.id, label: one.name, help: one.is_open ? undefined : 'Fermée' }))" />
      <form class="flex items-end gap-3" @submit.prevent="addCity.run()"><UiInput v-model="newCity" label="Nouvelle ville" :maxlength="60" :error="addCity.field('name')" /><UiButton type="submit" variant="secondary" :pending="addCity.pending.value">Ajouter</UiButton></form>
    </div>
    <LandmarkRequests v-if="cityId" :cities="data?.data ?? []" :city-id="cityId" @added="landmarks?.refetch()" />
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
      <LandmarkList ref="landmarks" :key="cityId" :city-id="cityId" />
    </div>
  </QueryState>
</template>
