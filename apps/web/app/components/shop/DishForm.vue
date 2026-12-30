<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Fiche d'un plat, pour l'ajouter ou le changer. Demande confirmation quand le prix surprend.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { contactWarning, useAction, useCategoriesIndex, type MyShopDishesStoreBody } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiInput, UiMoneyInput, UiNotice, UiPhotoPicker, UiSelect, money } from '@repas/ui'
import { ListChecks } from '@lucide/vue'
import type { Group } from './OptionGroups.vue'

export interface DishValues { name: string; category_id: string; price: number | null; description: string; photo_file_id: string | null; option_groups: Group[] }
const props = defineProps<{ photo?: string | null; photoProblem?: string | null; submit: (values: MyShopDishesStoreBody) => Promise<unknown>; label: string }>()
const dish = defineModel<DishValues>({ required: true })

/** Hors de ces prix, c'est souvent un zéro oublié ou en trop. */
const USUAL = { from: 200, to: 20_000 }
const { data: categories } = useCategoriesIndex()
const picker = usePhoto('dish')
const asking = ref(false)
const sending = ref(false)
const options = computed(() => (categories.value?.data ?? []).map((category) => ({ value: category.id, label: category.name })))

const save = useAction(async () => {
  asking.value = false
  await props.submit({ ...dish.value, price: dish.value.price ?? 0 })
})

/** Demande « C'est bien 100 000 F ? » avant d'enregistrer un prix étonnant. */
function check(): void {
  const price = dish.value.price
  if (price && (price < USUAL.from || price > USUAL.to)) asking.value = true
  else void save.run()
}
</script>

<template>
  <form class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-2 xl:gap-6" @submit.prevent="check">
    <UiCard class="grid gap-5 lg:p-5">
      <UiPhotoPicker v-model="dish.photo_file_id" v-model:sending="sending" label="Votre photo" help="Votre vrai plat, sans numéro dessus." :current="photo" :send="picker.send" :follow="picker.follow" :error="save.field('photo_file_id') ?? photoProblem" />
      <UiInput v-model="dish.name" label="Nom du plat" :maxlength="80" :error="save.field('name') ?? contactWarning(dish.name)" />
      <UiMoneyInput v-model="dish.price" label="Votre prix" :error="save.field('price')" />
      <UiSelect v-model="dish.category_id" label="Catégorie" :options :error="save.field('category_id')" />
      <ShopCategoryProposal />
      <UiInput v-model="dish.description" label="Description" multiline optional :maxlength="500" :error="save.field('description') ?? contactWarning(dish.description)" />
    </UiCard>
    <div class="grid gap-5">
      <UiCard class="grid gap-3 lg:p-5">
        <IconTitle :icon="ListChecks">Choix du client</IconTitle>
        <p class="text-soft">Gardez ce que vous proposez, enlevez le reste.</p>
        <ShopOptionGroups v-model="dish.option_groups" :field="save.field" />
      </UiCard>
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value" :disabled="sending">{{ sending ? 'Envoi de la photo…' : label }}</UiButton>
    </div>
    <UiDialog v-model:open="asking" :title="`C’est bien ${money(dish.price ?? 0)} ?`" text="Ce prix est inhabituel pour un plat.">
      <UiButton block @click="save.run()">Oui, c’est mon prix</UiButton>
      <UiButton variant="secondary" block @click="asking = false">Corriger</UiButton>
    </UiDialog>
  </form>
</template>
