<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 10:09
  @ Description: Une vendeuse à découvrir : photo, note, ville, nombre de plats et heure limite.
-->
<script setup lang="ts">
import type { Showcase200 } from '@repas/contracts'
import { UiCard, UiPhoto } from '@repas/ui'
import { Clock, MapPin } from '@lucide/vue'

defineProps<{ shop: Showcase200['shops'][number] }>()
</script>

<template>
  <UiCard :href="`/boutique/${shop.slug}`" flush class="h-full hover:border-link">
    <div class="aspect-3/2 overflow-hidden bg-block"><UiPhoto :photo="shop.photo" alt="" sizes="(min-width: 1024px) 260px, 208px" /></div>
    <div class="grid gap-1 p-3.5">
      <h3 class="text-sub font-bold">{{ shop.name }}</h3>
      <SaleShopRating v-if="shop.rating" :rating="shop.rating" /><p v-else class="text-help text-soft">Pas encore d’avis</p>
      <IconLine :icon="MapPin" class="text-help">{{ shop.city }}, {{ shop.dishes }} {{ shop.dishes > 1 ? 'plats' : 'plat' }}</IconLine>
      <IconLine :icon="Clock" class="text-help">Avant {{ sayMoment(shop.closes_at) }}</IconLine>
    </div>
  </UiCard>
</template>
