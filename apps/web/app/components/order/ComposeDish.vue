<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Composer un plat : choix obligatoires, suppléments, quantité, et le prix qui suit.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 09:49
-->
<script setup lang="ts">
import { UiButton, UiChoice, UiCounter, UiDialog, UiNotice, UiPhoto, UiPill, money, type PhotoUrls } from '@repas/ui'
import { Check, ShoppingBasket } from '@lucide/vue'

const props = defineProps<{ dish: (CartDish & { description?: string | null; photo?: PhotoUrls | null }) | null }>()
const emit = defineEmits<{ close: []; add: [item: CartItem] }>()
const chosen = ref<string[]>([])
const quantity = ref(1)
const missing = ref<string | null>(null)
/** Choix obligatoire qui manque encore : le bouton le dit avant qu'on appuie */
const next = computed(() => (props.dish ? missingGroup(props.dish, chosen.value) : null))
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

/** Ce choix unique et obligatoire : un seul bouton rond à la fois. */
function isSingle(group: CartGroup): boolean {
  return group.max_choices === 1 && group.min_choices === 1
}

/** Règle du groupe, en mots simples. */
function rule(group: CartGroup): string {
  if (group.min_choices === 0) return group.max_choices === 1 ? 'Si vous voulez' : `Si vous voulez, ${group.max_choices} au plus`
  return group.min_choices === group.max_choices ? `Choisissez-en ${group.min_choices}` : `De ${group.min_choices} à ${group.max_choices} choix`
}

/** Ajoute, ou amène sur le choix qui manque et le met en évidence. */
function add(): void {
  const group = next.value
  if (group) {
    missing.value = group.id
    const place = document.getElementById(`groupe-${group.id}`)
    place?.scrollIntoView({ block: 'center' })
    place?.querySelector<HTMLInputElement>('input:not(:disabled)')?.focus({ preventScroll: true })
    return
  }
  emit('add', { sale_dish_id: props.dish!.id, quantity: quantity.value, option_ids: chosen.value })
}
</script>

<template>
  <UiDialog :open="Boolean(dish)" :title="dish?.name ?? ''" :text="dish?.description ?? undefined" sheet @update:open="emit('close')">
    <template #media><UiPhoto v-if="dish" :photo="dish.photo" alt="" sizes="(min-width: 1024px) 448px, 480px" eager /></template>
    <template v-if="dish">
      <p class="text-sub font-bold tabular-nums">{{ money(dish.price) }}</p>
      <fieldset v-for="group in dish.option_groups" :id="`groupe-${group.id}`" :key="group.id" class="min-w-0 rounded-card border-[1.5px] p-3.5" :class="missing === group.id ? 'border-error' : 'border-line'">
        <legend class="sr-only">{{ group.name }}, {{ group.min_choices ? 'obligatoire' : 'facultatif' }}</legend>
        <div class="flex items-start justify-between gap-3" aria-hidden="true">
          <b class="text-sub">{{ group.name }}</b>
          <UiPill v-if="!group.min_choices">Facultatif</UiPill>
          <UiPill v-else-if="missingGroup({ ...dish, option_groups: [group] }, chosen)" class="bg-maize text-on-maize">Obligatoire</UiPill>
          <UiPill v-else tone="ok"><Check :size="15" />Choisi</UiPill>
        </div>
        <p class="mb-1 text-help" :class="missing === group.id ? 'font-semibold text-error' : 'text-soft'" :role="missing === group.id ? 'alert' : undefined">{{ rule(group) }}</p>
        <UiChoice
          v-for="option in group.options" :key="option.id" class="-mx-2 px-2 last:border-b-0 has-checked:bg-block has-checked:font-semibold" :type="isSingle(group) ? 'radio' : 'checkbox'" :name="group.id" :value="isSingle(group) ? option.id : undefined" :label="option.name"
          :aside="option.sold_out ? 'Épuisé' : option.extra_price ? `+ ${money(option.extra_price)}` : undefined" :disabled="option.sold_out || (isFull(group) && !chosen.includes(option.id))"
          :model-value="isSingle(group) ? (chosen.find((id) => id === option.id) ?? '') : chosen.includes(option.id)" @update:model-value="pick(group, option.id, Boolean($event))"
        />
      </fieldset>
      <UiNotice v-if="dish.max_per_customer && quantity >= dish.max_per_customer">{{ dish.max_per_customer }} au plus par personne.</UiNotice>
    </template>
    <template #footer>
      <div v-if="dish" class="flex flex-wrap items-center gap-3">
        <UiCounter v-model="quantity" label="Combien ?" :min="1" :max />
        <UiButton class="grow" @click="add"><template v-if="next">Choisissez : {{ next.name }}</template><template v-else><ShoppingBasket :size="20" aria-hidden="true" />Ajouter, {{ money(unitPrice(dish, chosen) * quantity) }}</template></UiButton>
      </div>
    </template>
  </UiDialog>
</template>
