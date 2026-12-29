<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Cherche un repère connu et le retient.
-->
<script setup lang="ts">
import { useLandmarksIndex } from '@repas/contracts'
import { UiButton, UiInput } from '@repas/ui'
import { X } from '@lucide/vue'

const props = defineProps<{ cityId?: string; label: string; help?: string; optional?: boolean; error?: string | null }>()
const landmark = defineModel<{ id: string; name: string } | null>({ required: true })
const typed = ref('')
const search = refDebounced(typed, 300)
const params = computed(() => ({ q: search.value, city_id: props.cityId || undefined }))
const { data: found } = useLandmarksIndex(params, { query: { enabled: computed(() => search.value.trim().length >= 2) } })

/** Retient ou enlève un repère. */
function choose(one: { id: string; name: string } | null): void {
  landmark.value = one
  typed.value = ''
}
</script>

<template>
  <div v-if="landmark" class="flex min-h-13 items-center justify-between gap-2 rounded-control bg-block pl-3.5">
    <span><span class="text-help text-soft">Repère</span><br /><b>{{ landmark.name }}</b></span>
    <UiButton variant="quiet" icon label="Enlever le repère" @click="choose(null)"><X :size="20" aria-hidden="true" /></UiButton>
  </div>
  <div v-else class="grid gap-1">
    <UiInput v-model="typed" :label :help placeholder="Marché, carrefour, église…" :optional autocomplete="off" :error />
    <ul v-if="search.length >= 2 && found" aria-label="Repères trouvés">
      <li v-for="one in found.data" :key="one.id"><button type="button" class="min-h-12 w-full border-b border-line text-left" @click="choose({ id: one.id, name: one.name })">{{ one.name }}</button></li>
      <li v-if="!found.data.length" class="py-2 text-help text-soft">Pas trouvé. Essayez un autre lieu connu.</li>
    </ul>
  </div>
</template>
