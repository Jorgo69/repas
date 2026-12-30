<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Plats d'une vente : cocher, puis dire combien, à quel prix et combien par client.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { useMyShopDishesIndex } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiCounter, UiMoneyInput, UiNotice, UiPhoto } from '@repas/ui'

export interface SaleLine { dish_id: string; price: number; max_quantity: number; max_per_customer: number | null }
defineProps<{ field: (name: string) => string | null; taken?: Record<string, number> }>()
const lines = defineModel<SaleLine[]>({ required: true })
const { data, isPending } = useMyShopDishesIndex()
const DEFAULT_QUANTITY = 20
const dishes = computed(() => data.value?.data.filter((dish) => dish.status === 'active' || lines.value.some((line) => line.dish_id === dish.id)) ?? [])

/** Place du plat dans la vente ; -1 s'il n'y est pas. */
const at = (id: string): number => lines.value.findIndex((line) => line.dish_id === id)

/** Ajoute ou enlève un plat. */
function toggle(id: string, price: number): void {
  const index = at(id)
  if (index >= 0) lines.value.splice(index, 1)
  else lines.value.push({ dish_id: id, price, max_quantity: DEFAULT_QUANTITY, max_per_customer: null })
}
</script>

<template>
  <UiNotice v-if="!isPending && !dishes.length" tone="wait">Ajoutez d’abord un plat.</UiNotice>
  <UiButton v-if="!isPending && !dishes.length" href="/ma-boutique/plats/nouveau" variant="secondary">Ajouter un plat</UiButton>
  <UiCard v-for="dish in dishes" :key="dish.id" class="grid gap-3">
    <div class="flex items-center gap-3">
      <span class="size-14 shrink-0 overflow-hidden rounded-control"><UiPhoto :photo="dish.photo" alt="" sizes="56px" /></span>
      <UiChoice :label="dish.name" :model-value="at(dish.id) >= 0" :disabled="Boolean(taken?.[dish.id])" :help="taken?.[dish.id] ? `Déjà ${counted(taken[dish.id]!)}` : undefined" class="grow border-0! py-0!" @update:model-value="toggle(dish.id, dish.price)" />
    </div>
    <template v-if="lines[at(dish.id)]">
      <span aria-hidden="true" class="-mb-1.5 font-semibold">Combien au total ?</span>
      <UiCounter v-model="lines[at(dish.id)]!.max_quantity" label="Combien au total ?" :min="Math.max(1, taken?.[dish.id] ?? 0)" :max="2000" />
      <UiMoneyInput :model-value="lines[at(dish.id)]!.price" label="Prix pour cette vente" :error="field(`dishes.${at(dish.id)}.price`)" @update:model-value="lines[at(dish.id)]!.price = $event ?? 0" />
      <UiChoice type="switch" label="Limiter par client" :model-value="lines[at(dish.id)]!.max_per_customer !== null" @update:model-value="lines[at(dish.id)]!.max_per_customer = $event ? 5 : null" />
      <span v-if="lines[at(dish.id)]!.max_per_customer !== null" aria-hidden="true" class="-mb-1.5 font-semibold">Maximum par client</span>
      <UiCounter v-if="lines[at(dish.id)]!.max_per_customer !== null" :model-value="lines[at(dish.id)]!.max_per_customer ?? 1" label="Maximum par client" :min="1" :max="100" @update:model-value="lines[at(dish.id)]!.max_per_customer = $event ?? null" />
      <template v-if="field(`dishes.${at(dish.id)}.dish_id`) ?? field(`dishes.${at(dish.id)}.max_quantity`)">
        <UiNotice tone="error">{{ field(`dishes.${at(dish.id)}.dish_id`) ?? field(`dishes.${at(dish.id)}.max_quantity`) }}</UiNotice>
        <UiButton :href="`/ma-boutique/plats/${dish.id}`" variant="secondary">Voir ce plat</UiButton>
      </template>
    </template>
  </UiCard>
</template>
