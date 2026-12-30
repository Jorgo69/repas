<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Plats de la vendeuse, avec l'état de leur photo.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { useMyShopDishesIndex, type MyShopDishesIndex200DataItem } from '@repas/contracts'
import { UiButton, UiDishCard, UiEmpty } from '@repas/ui'
import { Plus, UtensilsCrossed } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data, isPending, error, refetch } = useMyShopDishesIndex()

/** Dit seulement ce qui mérite son attention. */
function note(dish: MyShopDishesIndex200DataItem): string | undefined {
  if (dish.status === 'hidden_by_team') return 'Masqué par notre équipe'
  if (dish.status === 'archived') return 'Retiré de vos ventes'
  if (dish.own_photo?.state === 'refused') return 'Photo refusée, à reprendre'
  return dish.own_photo && dish.own_photo.state !== 'published' ? 'Photo en vérification' : undefined
}
</script>

<template>
  <PageTitle title="Mes plats"><template #action><UiButton href="/ma-boutique/plats/nouveau"><Plus :size="20" aria-hidden="true" />Ajouter un plat</UiButton></template></PageTitle>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" title="Pas encore de plat" text="Partez d’un modèle : Atassi, Amiwo, poulet braisé…" :icon="UtensilsCrossed" />
    <ul v-else class="grid grid-cols-2 gap-3 lg:grid-cols-3 lg:gap-4 xl:grid-cols-4"><li v-for="dish in data.data" :key="dish.id"><UiDishCard :name="dish.name" :price="dish.price" :photo="dish.photo" :details="note(dish)" sizes="(min-width: 64rem) 18rem, 50vw" :href="`/ma-boutique/plats/${dish.id}`" /></li></ul>
  </QueryState>
</template>
