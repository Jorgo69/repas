<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Composer un plat : choix obligatoires, suppléments, quantité, et le prix qui suit.
-->
<script setup lang="ts">
import { UiButton, UiChoice, UiCounter, UiDialog, UiNotice, money } from '@repas/ui'

const props = defineProps<{ dish: CartDish | null }>()
const emit = defineEmits<{ close: []; add: [item: CartItem] }>()
const chosen = ref<string[]>([])
const quantity = ref(1)
const missing = ref<string | null>(null)
const max = computed(() => Math.min(props.dish?.left ?? 1, props.dish?.max_per_customer ?? 100))

watch(() => props.dish, () => { chosen.value = []; quantity.value = 1; missing.value = null })

/** Coche ou décoche. Un seul choix possible : le nouveau remplace l'ancien. */
function pick(group: CartGroup, id: string, on: boolean): void {
  const others = group.options.map((option) => option.id)
  const kept = group.max_choices === 1 ? chosen.value.filter((one) => !others.includes(one)) : chosen.value.filter((one) => one !== id)
  chosen.value = on ? [...kept, id] : kept
  if (missing.value === group.id) missing.value = null
}

/** Le groupe est plein : les autres choix attendent. */
function isFull(group: CartGroup): boolean {
  return group.max_choices > 1 && group.options.filter((option) => chosen.value.includes(option.id)).length >= group.max_choices
}

/** Règle du groupe, en mots simples. */
function rule(group: CartGroup): string {
  if (group.min_choices === 0) return group.max_choices === 1 ? 'Facultatif' : `Facultatif, ${group.max_choices} au plus`
  return group.min_choices === group.max_choices ? `Choisissez-en ${group.min_choices}` : `De ${group.min_choices} à ${group.max_choices} choix`
}

/** Ajoute, ou amène sur le choix oublié. */
function add(): void {
  const group = missingGroup(props.dish!, chosen.value)
  if (group) {
    missing.value = group.id
    document.getElementById(`groupe-${group.id}`)?.scrollIntoView({ block: 'center' })
    return
  }
  emit('add', { sale_dish_id: props.dish!.id, quantity: quantity.value, option_ids: chosen.value })
}
</script>

<template>
  <UiDialog :open="Boolean(dish)" :title="dish?.name ?? ''" sheet @update:open="emit('close')">
    <template v-if="dish">
      <fieldset v-for="group in dish.option_groups" :id="`groupe-${group.id}`" :key="group.id" class="min-w-0">
        <legend class="font-bold">{{ group.name }}</legend>
        <p class="text-help" :class="missing === group.id ? 'font-semibold text-error' : 'text-soft'" :role="missing === group.id ? 'alert' : undefined">{{ rule(group) }}</p>
        <UiChoice
          v-for="option in group.options" :key="option.id" :type="group.max_choices === 1 && group.min_choices === 1 ? 'radio' : 'checkbox'" :name="group.id" :value="group.max_choices === 1 && group.min_choices === 1 ? option.id : undefined" :label="option.name"
          :aside="option.sold_out ? 'Épuisé' : option.extra_price ? `+ ${money(option.extra_price)}` : undefined" :disabled="option.sold_out || (isFull(group) && !chosen.includes(option.id))"
          :model-value="group.max_choices === 1 && group.min_choices === 1 ? (chosen.find((id) => id === option.id) ?? '') : chosen.includes(option.id)" @update:model-value="pick(group, option.id, Boolean($event))"
        />
      </fieldset>
      <UiCounter v-model="quantity" label="Combien ?" :min="1" :max />
      <UiNotice v-if="dish.max_per_customer && quantity >= dish.max_per_customer">{{ dish.max_per_customer }} au plus par personne.</UiNotice>
      <UiButton block @click="add">Ajouter, {{ money(unitPrice(dish, chosen) * quantity) }}</UiButton>
    </template>
  </UiDialog>
</template>
