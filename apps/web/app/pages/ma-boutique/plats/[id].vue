<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Changer un plat, le retirer des prochaines ventes ou l'y remettre.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { getMyShopDishesIndexQueryKey, myShopDishesUpdate, useAction, useMyShopDishesIndex, type MyShopDishesStoreBody } from '@repas/contracts'
import { UiButton, UiEmpty, UiNotice, showToast } from '@repas/ui'
import type { DishValues } from '~/components/shop/DishForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const id = String(useRoute().params.id)
const { $queryClient } = useNuxtApp()
const { data, isPending, error, refetch } = useMyShopDishesIndex()
const dish = computed(() => data.value?.data.find((one) => one.id === id))
const values = ref<DishValues | null>(null)

watch(dish, (one) => {
  if (!one || values.value) return
  values.value = { name: one.name, category_id: one.category.id, price: one.price, description: one.description ?? '', photo_file_id: one.own_photo?.state === 'refused' ? null : (one.own_photo?.id ?? null), option_groups: structuredClone(toRaw(one.option_groups)) }
}, { immediate: true })

/** Relit la liste et y retourne. */
async function back(text: string): Promise<void> {
  await $queryClient.invalidateQueries({ queryKey: getMyShopDishesIndexQueryKey() })
  showToast({ text })
  await navigateTo('/ma-boutique/plats')
}

/** Enregistre la fiche. */
async function submit(body: MyShopDishesStoreBody): Promise<void> {
  await myShopDishesUpdate(id, body)
  await back('Plat enregistré')
}

const toggle = useAction(async () => {
  const archived = dish.value?.status === 'archived'
  await myShopDishesUpdate(id, { status: archived ? 'active' : 'archived' })
  await back(archived ? 'Plat remis' : 'Plat retiré')
})
</script>

<template>
  <PageTitle :title="dish?.name ?? 'Plat'" back="/ma-boutique/plats" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!dish || !values" title="Ce plat n’existe pas" />
    <template v-else>
      <UiNotice v-if="dish.status === 'hidden_by_team'" tone="error">Notre équipe a masqué ce plat. La raison est dans votre message.</UiNotice>
      <ShopDishForm v-model="values" :photo="dish.photo?.medium ?? dish.photo?.small" :photo-problem="dish.own_photo?.state === 'refused' ? dish.own_photo.reason : null" :submit label="Enregistrer" />
      <UiNotice v-if="toggle.message.value" tone="error">{{ toggle.message.value }}</UiNotice>
      <UiButton v-if="dish.status !== 'hidden_by_team'" variant="quiet" class="w-fit justify-self-center" :pending="toggle.pending.value" @click="toggle.run()">{{ dish.status === 'archived' ? 'Remettre dans mes ventes' : 'Retirer de mes ventes' }}</UiButton>
    </template>
  </QueryState>
</template>
