<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 15:49
  @ Description: Repères d'une ville : ajouter, corriger la position, vérifier, mettre en avant, masquer.
-->
<script setup lang="ts">
import { teamLandmarksStore, teamLandmarksUpdate, useAction, useTeamLandmarksIndex, type TeamLandmarksIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, UiPill, showToast } from '@repas/ui'
import { computed, reactive, ref } from 'vue'
import { mapLink, readPosition, writePosition } from '../places'

const props = defineProps<{ cityId: string }>()
const search = ref('')
const { data, refetch } = useTeamLandmarksIndex(computed(() => ({ city_id: props.cityId, q: search.value || undefined })))
defineExpose({ refetch })
/** Avec un identifiant, on corrige ; sinon, on ajoute */
const form = reactive({ id: '', name: '', position: '' })
const toCheck = computed(() => data.value?.data.filter((one) => !one.is_checked && one.is_active).length ?? 0)

/** Vide le formulaire. */
const reset = () => Object.assign(form, { id: '', name: '', position: '' })
/** Reprend un repère pour le corriger. */
function edit(one: TeamLandmarksIndex200DataItem): void {
  save.error.value = null
  Object.assign(form, { id: one.id, name: one.name, position: writePosition(one) })
}
const save = useAction(async () => {
  const place = { name: form.name.trim(), ...readPosition(form.position)! }
  // Corriger une position, c'est l'avoir vérifiée
  if (form.id) await teamLandmarksUpdate(form.id, { ...place, is_checked: true })
  else await teamLandmarksStore({ city_id: props.cityId, ...place })
  await refetch()
  showToast({ text: form.id ? 'Repère corrigé' : 'Repère ajouté' })
  reset()
})
const change = useAction(async (id: string, now: { is_active?: boolean; is_main?: boolean; is_checked?: boolean }) => { await teamLandmarksUpdate(id, now); await refetch() })
</script>

<template>
  <UiCard class="grid gap-4">
    <h2 class="flex flex-wrap items-center gap-2 text-sub font-bold">Repères<UiPill v-if="toCheck" tone="wait">{{ toCheck }} à vérifier</UiPill></h2>
    <form class="grid gap-3" @submit.prevent="save.run()">
      <UiInput v-model="form.name" label="Nom du repère" :maxlength="100" :error="save.field('name')" />
      <UiInput v-model="form.position" label="Position" help="Copiée d’une carte : 6.3733, 2.4106" :error="save.field('latitude') ?? save.field('longitude')" />
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <div class="flex gap-2"><UiButton type="submit" variant="secondary" :pending="save.pending.value" :disabled="!readPosition(form.position) || !form.name.trim()">{{ form.id ? 'Enregistrer la correction' : 'Ajouter le repère' }}</UiButton><UiButton v-if="form.id" variant="quiet" @click="reset">Annuler</UiButton></div>
    </form>
    <UiInput v-model.lazy="search" label="Chercher un repère" type="search" />
    <UiNotice v-if="change.message.value" tone="error">{{ change.message.value }}</UiNotice>
    <ul aria-label="Repères">
      <li v-for="one in data?.data" :key="one.id" class="grid gap-1 border-b border-line py-2">
        <p class="flex flex-wrap items-center gap-2"><b :class="!one.is_active && 'text-soft line-through'">{{ one.name }}</b><UiPill v-if="!one.is_checked" tone="wait">À vérifier</UiPill><UiPill v-if="one.is_main">Montré en premier</UiPill></p>
        <div class="-ml-3 flex flex-wrap">
          <a :href="mapLink(one)" target="_blank" rel="noopener noreferrer" class="flex min-h-12 items-center px-3 font-semibold text-link" :aria-label="`Carte : ${one.name}`">Carte</a>
          <UiButton v-if="!one.is_checked" variant="quiet" :label="`Position juste : ${one.name}`" :action="() => change.run(one.id, { is_checked: true })">Position juste</UiButton>
          <UiButton variant="quiet" :label="`Corriger ${one.name}`" @click="edit(one)">Corriger</UiButton>
          <UiButton variant="quiet" :label="`${one.is_main ? 'Ne plus montrer en premier' : 'Montrer en premier'} : ${one.name}`" :action="() => change.run(one.id, { is_main: !one.is_main })">{{ one.is_main ? 'Ne plus montrer en premier' : 'Montrer en premier' }}</UiButton>
          <UiButton variant="quiet" :label="`${one.is_active ? 'Masquer' : 'Montrer'} ${one.name}`" :action="() => change.run(one.id, { is_active: !one.is_active })">{{ one.is_active ? 'Masquer' : 'Montrer' }}</UiButton>
        </div>
      </li>
    </ul>
  </UiCard>
</template>
