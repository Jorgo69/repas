<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Nouveau plat : partir d'un modèle ou d'une page blanche, puis mettre son prix.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { getMyShopDishesIndexQueryKey, myShopDishesStore, useMyShopDishTemplatesIndex, type MyShopDishTemplatesIndex200DataItem, type MyShopDishesStoreBody } from '@repas/contracts'
import { UiButton, UiPhoto, UiSteps, showToast } from '@repas/ui'
import { ArrowLeft, Pencil } from '@lucide/vue'
import type { DishValues } from '~/components/shop/DishForm.vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { $queryClient } = useNuxtApp()
const { data: shop } = useShop()
const { data: templates, isPending, error, refetch } = useMyShopDishTemplatesIndex()
const { form: draft, clear } = useDraft('plat', { dish: null as DishValues | null, template_id: null as string | null })
const template = computed(() => templates.value?.data.find((one) => one.id === draft.template_id))

/** Remplit la fiche avec le modèle, ou la laisse vide. */
function start(from?: MyShopDishTemplatesIndex200DataItem): void {
  draft.template_id = from?.id ?? null
  draft.dish = { name: from?.name ?? '', category_id: from?.category_id ?? '', price: from?.suggested_price ?? null, description: '', photo_file_id: null, option_groups: structuredClone(toRaw(from?.option_groups) ?? []) }
}

/** Enregistre, puis montre la liste. */
async function submit(values: MyShopDishesStoreBody): Promise<void> {
  await myShopDishesStore({ ...values, template_id: draft.template_id })
  clear()
  await $queryClient.invalidateQueries({ queryKey: getMyShopDishesIndexQueryKey() })
  showToast({ text: 'Plat ajouté' })
  await navigateTo('/ma-boutique/plats')
}
</script>

<template>
  <UiSteps v-if="shop && ['incomplete', 'to_review'].includes(shop.status)" :current="3" :total="3" />
  <template v-if="draft.dish">
    <PageTitle title="Votre plat" />
    <UiButton variant="quiet" class="w-fit" @click="draft.dish = null"><ArrowLeft :size="20" aria-hidden="true" />Choisir un autre modèle</UiButton>
    <ShopDishForm v-model="draft.dish" :photo="template?.photo?.medium" :submit label="Ajouter ce plat" />
  </template>
  <template v-else>
    <PageTitle title="Quel plat ?" text="Les choix habituels sont déjà prêts. Vous changez tout ce que vous voulez." />
    <QueryState :pending="isPending" :error @retry="refetch()">
      <ul class="grid grid-cols-2 gap-3 lg:grid-cols-3 lg:gap-4 xl:grid-cols-4">
        <li v-for="one in templates?.data" :key="one.id"><button type="button" class="grid w-full gap-2 overflow-hidden rounded-card border border-line pb-3 text-left hover:border-link" @click="start(one)"><span class="aspect-4/3 w-full overflow-hidden"><UiPhoto :photo="one.photo" alt="" sizes="(min-width: 64rem) 18rem, 50vw" /></span><b class="px-3">{{ one.name }}</b></button></li>
      </ul>
      <UiButton variant="secondary" block @click="start()"><Pencil :size="20" aria-hidden="true" />Mon plat n’est pas là</UiButton>
    </QueryState>
  </template>
</template>
