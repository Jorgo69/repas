<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 09:36
  @ Description: Un plat d'une vente. Téléphone : une ligne, photo à droite, pour comparer sans tout faire défiler. Ordinateur : une carte dans la grille.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 10:25
-->
<script setup lang="ts">
import { UiButton, UiCard, UiPhoto, UiPill, money, type PhotoUrls } from '@repas/ui'
import { Plus, ShoppingBasket } from '@lucide/vue'

defineProps<{ dish: Pick<CartDish, 'id' | 'name' | 'price' | 'left'> & { description: string | null; photo: PhotoUrls | null }; isOpen: boolean; inCart: number; eager?: boolean; href?: string }>()
const emit = defineEmits<{ choose: [] }>()
</script>

<template>
  <UiCard flush class="relative h-full" :class="isOpen && dish.left > 0 && 'hover:border-link'">
    <div class="grid h-full grid-cols-[minmax(0,1fr)_7.5rem] sm:grid-cols-1 sm:grid-rows-[auto_1fr]">
      <div class="order-last p-3 sm:order-none sm:p-0" :class="dish.left === 0 && 'opacity-50'"><div class="aspect-square overflow-hidden rounded-control sm:aspect-3/2 sm:rounded-none"><UiPhoto :photo="dish.photo" :alt="dish.name" sizes="(min-width: 1024px) 260px, (min-width: 640px) 50vw, 120px" :eager /></div></div>
      <div class="flex flex-col items-start gap-1 p-3.5">
        <component :is="href ? 'h3' : 'h2'" class="text-sub font-bold">{{ dish.name }}</component>
        <b class="tabular-nums">{{ money(dish.price) }}</b>
        <p v-if="dish.description" class="line-clamp-2 text-help text-soft">{{ dish.description }}</p>
        <p v-if="dish.left > 0 && dish.left <= 10" class="text-help font-semibold">Il en reste {{ dish.left }}</p>
        <UiPill v-if="inCart" tone="ok"><ShoppingBasket :size="15" aria-hidden="true" />{{ inCart }} dans le panier</UiPill>
        <template v-if="dish.left === 0"><UiPill>Épuisé</UiPill><SaleWaitDish v-if="isOpen" :dish /></template>
        <!-- « after » étend le bouton à toute la carte : on peut toucher la photo -->
        <div v-else-if="isOpen" class="mt-auto w-full pt-1.5"><UiButton :label="`Choisir ${dish.name}`" :href variant="secondary" class="after:absolute after:inset-0 sm:w-full" @click="emit('choose')"><Plus :size="20" aria-hidden="true" />Choisir</UiButton></div>
      </div>
    </div>
  </UiCard>
</template>
