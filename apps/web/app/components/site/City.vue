<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Choix de la ville : tout le site montre d'abord ce qui se mange près de la personne.
-->
<script setup lang="ts">
import { UiChoice, UiDialog } from '@repas/ui'
import { ChevronDown, MapPin } from '@lucide/vue'

const { city, cities, choose, suspense } = useCity()
const open = ref(false)
onServerPrefetch(suspense)
const options = computed(() => [{ id: null, name: 'Toutes les villes' }, ...cities.value])

/** Retient la ville et ferme aussitôt : un seul geste. */
function pick(id: string | null): void {
  choose(id)
  open.value = false
}
</script>

<template>
  <div>
    <UiDialog v-model:open="open" title="Où êtes-vous ?" sheet>
      <template #trigger><button type="button" class="flex min-h-12 items-center gap-1.5 rounded-control px-2 font-semibold hover:bg-block"><MapPin :size="20" class="text-link" aria-hidden="true" /><span class="sr-only">Ville : </span>{{ city?.name ?? 'Toutes les villes' }}<ChevronDown :size="18" aria-hidden="true" /></button></template>
      <div role="radiogroup" aria-label="Ville"><UiChoice v-for="one in options" :key="one.id ?? 'toutes'" type="radio" name="ville" :value="one.id ?? 'toutes'" :label="one.name" :model-value="city?.id ?? 'toutes'" @update:model-value="pick(one.id)" /></div>
    </UiDialog>
  </div>
</template>
