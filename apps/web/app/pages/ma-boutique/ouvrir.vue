<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Étape 1 sur 3 : le nom de la boutique et son lieu.
-->
<script setup lang="ts">
import { contactWarning, getMyShopShowQueryKey, myShopShow, myShopStore, useAction } from '@repas/contracts'
import { UiButton, UiInput, UiNotice, UiSteps } from '@repas/ui'
import type { Place } from '~/components/shop/PlaceFields.vue'

definePageMeta({ middleware: ['connecte', async () => {
  // Déjà ouverte : rien à refaire ici
  if (await myShopShow().then(() => true, () => false)) return navigateTo('/ma-boutique', { replace: true })
}] })
const { $queryClient } = useNuxtApp()
const { form, clear } = useDraft('boutique', { name: '', place: { city_id: '', place_description: '', landmark_id: null, landmark_name: '', latitude: null, longitude: null } as Place })

const save = useAction(async () => {
  const { city_id, place_description, landmark_id, latitude, longitude } = form.place
  await myShopStore({ name: form.name, city_id, place_description, landmark_id, latitude, longitude })
  clear()
  await $queryClient.resetQueries({ queryKey: getMyShopShowQueryKey() })
  await navigateTo('/ma-boutique/verification')
})
</script>

<template>
  <UiSteps :current="1" :total="3" />
  <PageTitle title="Votre boutique" text="Vos clients ne voient jamais votre nom, votre numéro ni votre position exacte." />
  <form class="grid gap-5" @submit.prevent="save.run()">
    <UiInput v-model="form.name" label="Nom de la boutique" help="C’est ce que vos clients verront." placeholder="Chez Afi" :maxlength="60" :error="save.field('name') ?? contactWarning(form.name)" />
    <ShopPlaceFields v-model="form.place" :field="save.field" />
    <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="save.pending.value">Continuer</UiButton>
  </form>
</template>
