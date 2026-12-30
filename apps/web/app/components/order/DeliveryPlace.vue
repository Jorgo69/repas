<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Où livrer : une indication toujours, un repère ou la position pour le prix, et le prix tout de suite.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { errorMessage, useDeliveryQuotesStore } from '@repas/contracts'
import { UiButton, UiChoice, UiInput, UiNotice, UiPhoneInput, money } from '@repas/ui'
import { LifeBuoy, LocateFixed, Store } from '@lucide/vue'
import type { Position } from '../place/LocateButton.vue'

export interface OrderPlace { description: string; landmark: { id: string; name: string } | null; position: Position | null; for_other: boolean; receiver_name: string; receiver_phone: string }
const props = defineProps<{ saleSlug: string; field: (name: string) => string | null; canPickup: boolean; byShop?: boolean; /** Ville de la boutique : ses repères sont montrés en premier */ cityId?: string }>()
const emit = defineEmits<{ pickup: [] }>()
const locator = useTemplateRef('locator')
const place = defineModel<OrderPlace>({ required: true })
/** Prix trouvé ; rien tant que le lieu manque ou s'il est trop loin */
const price = defineModel<number | null>('price', { required: true })
const { data: quote, error, mutate, reset, isPending } = useDeliveryQuotesStore()

watch(() => [place.value.position, place.value.landmark?.id], () => {
  price.value = null
  reset()
  const at = place.value.position ?? (place.value.landmark ? { landmark_id: place.value.landmark.id } : null)
  if (at) mutate({ data: { sale_slug: props.saleSlug, ...at } }, { onSuccess: (found) => { price.value = found.price } })
}, { immediate: true, deep: true })
</script>

<template>
  <div class="grid gap-4">
    <UiInput v-model="place.description" label="Où livrer ?" help="Portail bleu, en face de la pharmacie…" multiline required data-champ="place.description" :maxlength="300" :error="field('place.description')" />
    <div class="grid gap-4" data-champ="place.landmark_id">
      <!-- Saisi par la vendeuse : sa position n'est pas celle du client -->
      <PlaceLocateButton v-if="!byShop" ref="locator" v-model="place.position" />
      <PlaceLandmarkPicker v-if="!place.position" v-model="place.landmark" :label="byShop ? 'Un repère connu, tout près' : 'Ou un repère connu, tout près'" :suggest-city-id="cityId" :error="field('place.landmark_id')">
        <template #lost="{ place: name }">
          <PlaceProposeLandmark v-if="byShop" :name />
          <div v-else class="grid gap-2 sm:grid-cols-2">
            <UiButton variant="secondary" block @click="locator?.locate()"><LocateFixed :size="20" aria-hidden="true" />Utiliser ma position</UiButton>
            <UiButton v-if="canPickup" variant="secondary" block @click="emit('pickup')"><Store :size="20" aria-hidden="true" />Je viens chercher</UiButton>
            <HelpDialog><UiButton variant="quiet" block><LifeBuoy :size="20" aria-hidden="true" />Demander de l’aide</UiButton></HelpDialog>
          </div>
        </template>
      </PlaceLandmarkPicker>
    </div>
    <div role="status">
      <p v-if="isPending" class="text-soft">Calcul du prix…</p>
      <UiNotice v-else-if="error" tone="error">{{ errorMessage(error) }}</UiNotice>
      <UiNotice v-else-if="quote && quote.price === null" tone="error">{{ byShop ? 'C’est trop loin pour vos livraisons.' : 'C’est trop loin pour cette vendeuse.' }}{{ canPickup && !byShop ? ' Vous pouvez venir chercher votre plat.' : '' }}</UiNotice>
      <p v-else-if="quote" class="font-semibold">Livraison : {{ money(quote.price ?? 0) }}</p>
    </div>
    <UiChoice v-if="!byShop" v-model="place.for_other" type="switch" label="C’est pour une autre personne" />
    <template v-if="place.for_other">
      <UiInput v-model="place.receiver_name" label="Son nom" required data-champ="receiver.name" :maxlength="80" :error="field('receiver.name')" />
      <UiPhoneInput v-model="place.receiver_phone" label="Son numéro" required data-champ="receiver.phone" :error="field('receiver.phone')" />
    </template>
  </div>
</template>
