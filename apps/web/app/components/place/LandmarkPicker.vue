<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Repère connu : une liste dès qu'on touche le champ, une recherche tolérante, et des solutions si le lieu manque.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { landmarkMissesStore, useLandmarksIndex } from '@repas/contracts'
import { UiButton, UiInput } from '@repas/ui'
import { MapPin, X } from '@lucide/vue'
import { keepPreviousData } from '@tanstack/vue-query'

/** `cityId` limite la recherche à une ville ; `suggestCityId` choisit seulement les repères montrés avant d'écrire */
const props = defineProps<{ cityId?: string; suggestCityId?: string; label: string; help?: string; optional?: boolean; error?: string | null }>()
defineSlots<{ lost?: (props: { place: string }) => unknown }>()
const landmark = defineModel<{ id: string; name: string } | null>({ required: true })
const typed = ref('')
const search = refDebounced(computed(() => typed.value.trim()), 300)
const hasText = computed(() => search.value.length >= 2)
const open = ref(false)
const params = computed(() => (hasText.value ? { q: search.value, city_id: props.cityId || undefined } : { city_id: props.cityId || props.suggestCityId || undefined }))
const { data: found, isPlaceholderData } = useLandmarksIndex(params, { query: { enabled: computed(() => open.value || hasText.value), placeholderData: keepPreviousData, staleTime: 60_000 } })
/** Le lieu tapé n'est pas dans notre liste, même s'il y a des noms ressemblants. */
const isLost = computed(() => hasText.value && !isPlaceholderData.value && Boolean(found.value && (found.value.is_close || !found.value.data.length)))
const title = computed(() => (!hasText.value ? 'Les plus connus' : isLost.value ? 'Vouliez-vous dire ?' : 'Repères trouvés'))

// Deux secondes sans taper : la personne a fini d'écrire son lieu, on le note pour l'équipe
const noted = new Set<string>()
const lostPlace = refDebounced(computed(() => (isLost.value ? search.value : '')), 2000)
watch(lostPlace, (place) => {
  if (!place || noted.has(place)) return
  noted.add(place)
  // Une aide pour nous : son échec ne regarde pas la personne
  landmarkMissesStore({ q: place.slice(0, 60) }).catch(() => undefined)
})

/** Retient ou enlève un repère. */
function choose(one: { id: string; name: string } | null): void {
  landmark.value = one
  typed.value = ''
  open.value = false
}
/** On quitte le champ et sa liste. Un court délai : la page ne doit pas bouger pendant un clic. */
function leave(event: FocusEvent): void {
  const area = event.currentTarget as HTMLElement
  setTimeout(() => { if (!area.contains(document.activeElement)) open.value = false }, 250)
}
</script>

<template>
  <div v-if="landmark" class="flex min-h-13 items-center justify-between gap-2 rounded-control bg-block pl-3.5">
    <span><span class="text-help text-soft">Repère</span><br /><b>{{ landmark.name }}</b></span>
    <UiButton variant="quiet" icon label="Enlever le repère" @click="choose(null)"><X :size="20" aria-hidden="true" /></UiButton>
  </div>
  <div v-else class="grid gap-1" @focusin="open = true" @focusout="leave" @keydown.esc="open = false">
    <!-- Entrée ne doit pas envoyer toute la commande : elle prend le premier repère trouvé -->
    <UiInput v-model="typed" :label :help placeholder="Marché, carrefour, quartier…" :optional autocomplete="off" :error @keydown.enter.prevent="hasText && !isLost && found?.data[0] && choose(found.data[0])" />
    <!-- Garder le doigt appuyé sur la liste ne fait pas quitter le champ -->
    <div v-if="(open || hasText) && found?.data.length" @mousedown.prevent>
      <p class="pt-1 text-help font-semibold text-soft">{{ title }}</p>
      <ul :aria-label="title">
        <li v-for="one in found.data" :key="one.id"><button type="button" class="flex min-h-12 w-full items-center gap-2 border-b border-line text-left" @click="choose({ id: one.id, name: one.name })"><MapPin :size="18" class="shrink-0 text-soft" aria-hidden="true" /><span class="grow">{{ one.name }}</span><span v-if="!cityId" class="text-help text-soft">{{ one.city }}</span></button></li>
      </ul>
      <p v-if="!hasText" class="pt-2 text-help text-soft">Pas le vôtre ? Écrivez son nom.</p>
    </div>
    <div v-if="isLost" class="mt-1 grid gap-3 rounded-control p-3.5" :class="found?.data.length ? 'bg-block' : 'bg-wait-block'" role="status">
      <p v-if="found?.data.length"><b>Ce n’est pas ça ?</b> Choisissez un lieu connu tout près.</p>
      <p v-else><b>« {{ search }} » n’est pas encore dans notre liste.</b> Nous le notons. En attendant, choisissez un lieu connu tout près.</p>
      <slot name="lost" :place="search" />
    </div>
  </div>
</template>
