<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Lieu d'une boutique : une indication avec ses mots, un repère connu, et la position si elle le veut.
-->
<script setup lang="ts">
import { contactWarning, useConfig, useLandmarksIndex } from '@repas/contracts'
import { UiButton, UiInput, UiNotice, UiSelect } from '@repas/ui'
import { LocateFixed, X } from '@lucide/vue'

export interface Place { city_id: string; place_description: string; landmark_id: string | null; landmark_name: string; latitude: number | null; longitude: number | null }
defineProps<{ field: (name: string) => string | null }>()
const place = defineModel<Place>({ required: true })

const { data: config } = useConfig()
const cities = computed(() => (config.value?.cities ?? []).map((city) => ({ value: city.id, label: city.name })))
const typed = ref('')
const search = refDebounced(typed, 300)
const params = computed(() => ({ q: search.value, city_id: place.value.city_id || undefined }))
const { data: found } = useLandmarksIndex(params, { query: { enabled: computed(() => search.value.trim().length >= 2) } })
const locating = ref(false)
const refused = ref(false)

/** Un repère appartient à sa ville : changer de ville l'enlève. */
watch(() => place.value.city_id, (_, before) => { if (before) choose(null, '') })

/** Retient ou enlève un repère. */
function choose(id: string | null, name: string): void {
  Object.assign(place.value, { landmark_id: id, landmark_name: name })
  typed.value = ''
}

/** Demande la position au téléphone. Un refus n'empêche rien. */
function locate(): void {
  locating.value = true
  refused.value = false
  navigator.geolocation.getCurrentPosition(({ coords }) => {
    Object.assign(place.value, { latitude: coords.latitude, longitude: coords.longitude })
    locating.value = false
  }, () => {
    refused.value = true
    locating.value = false
  }, { enableHighAccuracy: true, timeout: 15_000 })
}
</script>

<template>
  <UiSelect v-model="place.city_id" label="Ville" :options="cities" :error="field('city_id')" />
  <UiInput v-model="place.place_description" label="Où cuisinez-vous ?" help="Avec vos mots : « Portail bleu, en face de la pharmacie ». Vos clients ne la voient pas." multiline :maxlength="300" :error="field('place_description') ?? contactWarning(place.place_description)" />
  <div v-if="place.landmark_id" class="flex min-h-13 items-center justify-between gap-2 rounded-control bg-block pl-3.5">
    <span><span class="text-help text-soft">Repère</span><br /><b>{{ place.landmark_name }}</b></span>
    <UiButton variant="quiet" icon label="Enlever le repère" @click="choose(null, '')"><X :size="20" aria-hidden="true" /></UiButton>
  </div>
  <div v-else class="grid gap-1">
    <UiInput v-model="typed" label="Repère connu, tout près" help="Pour calculer le prix de la livraison." placeholder="Marché, carrefour, église…" optional autocomplete="off" :error="field('landmark_id')" />
    <ul v-if="search.length >= 2 && found" aria-label="Repères trouvés">
      <li v-for="landmark in found.data" :key="landmark.id"><button type="button" class="min-h-12 w-full border-b border-line text-left" @click="choose(landmark.id, landmark.name)">{{ landmark.name }}</button></li>
      <li v-if="!found.data.length" class="py-2 text-help text-soft">Pas trouvé. Votre indication suffit.</li>
    </ul>
  </div>
  <div class="grid gap-2">
    <UiButton variant="secondary" :pending="locating" @click="locate"><LocateFixed :size="20" aria-hidden="true" />{{ place.latitude ? 'Position enregistrée, refaire' : 'Je suis ici' }}</UiButton>
    <p class="text-help text-soft">Facultatif. Votre position reste entre nous.</p>
    <UiNotice v-if="refused" tone="wait">Position non reçue. Vous pouvez continuer sans elle.</UiNotice>
  </div>
</template>
