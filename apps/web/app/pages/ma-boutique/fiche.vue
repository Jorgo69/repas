<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Fiche de la boutique : nom, photo, lieu, numéro de retrait.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { contactWarning, myShopUpdate, useAction } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, UiPhotoPicker, showToast } from '@repas/ui'
import { CircleUser, IdCard, Star, Truck } from '@lucide/vue'
import type { Place } from '~/components/shop/PlaceFields.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: shop, isPending, error, refetch, reload } = useShop()
const photo = usePhoto('shop')
const sending = ref(false)
const form = reactive({ name: '', photo_file_id: null as string | null, place: null as Place | null })

// Remplit une seule fois : une relecture en arrière-plan n'efface pas la saisie
watch(shop, (value) => {
  if (!value || form.place) return
  form.name = value.name
  form.place = { city_id: value.city.id, place_description: value.place_description, landmark_id: value.landmark?.id ?? null, landmark_name: value.landmark?.name ?? '', latitude: null, longitude: null }
}, { immediate: true })

const save = useAction(async () => {
  const { city_id, place_description, landmark_id, latitude, longitude } = form.place!
  await myShopUpdate({
    name: form.name, city_id, place_description, landmark_id,
    // Absents = inchangés : on ne perd ni la photo ni la position déjà données
    ...(form.photo_file_id && { photo_file_id: form.photo_file_id }), ...(latitude && { latitude, longitude }),
  })
  await reload()
  showToast({ text: 'Boutique enregistrée' })
})
</script>

<template>
  <PageTitle title="Ma boutique" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem] xl:gap-6">
      <UiCard v-if="shop && form.place" class="lg:p-5">
        <form class="grid gap-5" @submit.prevent="save.run()">
          <UiPhotoPicker v-model="form.photo_file_id" v-model:sending="sending" label="Photo de la boutique" help="Vous, votre cuisine ou vos plats. Sans numéro." :current="shop.photo?.medium ?? shop.photo?.small" :send="photo.send" :follow="photo.follow" :error="save.field('photo_file_id')" />
          <UiInput v-model="form.name" label="Nom de la boutique" :maxlength="60" :error="save.field('name') ?? contactWarning(form.name)" />
          <ShopPlaceFields v-model="form.place" :field="save.field" />
          <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
          <UiButton type="submit" block :pending="save.pending.value" :disabled="sending">{{ sending ? 'Envoi de la photo…' : 'Enregistrer' }}</UiButton>
        </form>
      </UiCard>
      <nav aria-label="Réglages" class="grid gap-3">
        <EntryCard href="/ma-boutique/livraison" :icon="Truck" title="Prix de livraison" :text="shop?.delivery_prices === 'own' ? 'Les vôtres' : 'Nos modèles'" />
        <EntryCard href="/ma-boutique/verification" :icon="IdCard" title="Pièce et numéro de retrait" :text="shop?.payout_accounts[0] ? `Vos gains vont au •• ${shop.payout_accounts[0].last4}` : 'À donner'" />
        <EntryCard href="/ma-boutique/avis" :icon="Star" title="Avis" text="Lire et répondre" class="lg:hidden" />
        <EntryCard href="/compte" :icon="CircleUser" title="Mon compte" text="Se déconnecter" class="lg:hidden" />
      </nav>
    </div>
  </QueryState>
</template>
