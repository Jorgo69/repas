<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Lieu d'une boutique : une indication avec ses mots, un repère connu, et la position si elle le veut.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 23:14
-->
<script setup lang="ts">
import { contactWarning, useConfig } from '@repas/contracts'
import { UiInput, UiSelect } from '@repas/ui'

export interface Place { city_id: string; place_description: string; landmark_id: string | null; landmark_name: string; latitude: number | null; longitude: number | null }
defineProps<{ field: (name: string) => string | null }>()
const place = defineModel<Place>({ required: true })

const { data: config } = useConfig()
const cities = computed(() => (config.value?.cities ?? []).map((city) => ({ value: city.id, label: city.name })))
const landmark = computed({
  get: () => (place.value.landmark_id ? { id: place.value.landmark_id, name: place.value.landmark_name } : null),
  set: (one) => { Object.assign(place.value, { landmark_id: one?.id ?? null, landmark_name: one?.name ?? '' }) },
})
const position = computed({
  get: () => (place.value.latitude !== null && place.value.longitude !== null ? { latitude: place.value.latitude, longitude: place.value.longitude } : null),
  set: (one) => { Object.assign(place.value, one ?? { latitude: null, longitude: null }) },
})

/** Un repère appartient à sa ville : changer de ville l'enlève. */
watch(() => place.value.city_id, (_, before) => { if (before) landmark.value = null })
</script>

<template>
  <UiSelect v-model="place.city_id" label="Ville" :options="cities" :error="field('city_id')" />
  <UiInput v-model="place.place_description" label="Où cuisinez-vous ?" help="Avec vos mots : « Portail bleu, en face de la pharmacie ». Vos clients ne la voient pas." multiline :maxlength="300" :error="field('place_description') ?? contactWarning(place.place_description)" />
  <PlaceLandmarkPicker v-model="landmark" :city-id="place.city_id" label="Repère connu, tout près" help="Pour calculer le prix de la livraison." optional :error="field('landmark_id')" />
  <div class="grid gap-2">
    <PlaceLocateButton v-model="position" />
    <p class="text-help text-soft">Facultatif. Votre position reste entre nous.</p>
  </div>
</template>
