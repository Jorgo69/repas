<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Changer son jour, son lieu ou ses choix. Seul ce qui a le même prix se propose.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { trackingUpdate, useAction, useSalesShow, type TrackingShow200, type TrackingUpdateBody } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'
import { Pencil } from '@lucide/vue'
import type { Position } from '~/components/place/LocateButton.vue'

const props = defineProps<{ token: string; order: TrackingShow200; refresh: () => Promise<unknown> }>()
const open = ref(false)
const { data: sale } = useSalesShow(props.order.sale_slug, { query: { enabled: open } })
const slotId = ref('')
const options = ref<Record<string, string[]>>({})
const moving = ref(false)
const place = ref({ description: '', landmark: null as { id: string; name: string } | null, position: null as Position | null })
/** Repart toujours de la commande telle qu'elle est. */
watch(open, (now) => {
  if (!now) return
  slotId.value = props.order.slot.id
  options.value = Object.fromEntries(props.order.items.map((item) => [item.id, [...item.option_ids]]))
  moving.value = false
  place.value = { description: '', landmark: null, position: null }
  save.error.value = null
})
/** Groupes d'un plat où un autre choix coûte la même chose. */
const lines = computed(() => props.order.items.map((item) => ({
  item,
  groups: samePrices(sale.value?.dishes.find((dish) => dish.id === item.sale_dish_id)?.option_groups ?? [], item.option_ids),
})).filter((line) => line.groups.length))

/** Remplace le choix d'un groupe. */
function pick(itemId: string, group: { options: { id: string }[] }, id: string): void {
  const others = group.options.map((option) => option.id)
  options.value[itemId] = [...(options.value[itemId] ?? []).filter((one) => !others.includes(one)), id]
}

const save = useAction(async () => {
  const body: TrackingUpdateBody = {}
  if (slotId.value !== props.order.slot.id) body.slot_id = slotId.value
  if (moving.value) body.place = { description: place.value.description, ...(place.value.position ?? { landmark_id: place.value.landmark?.id }) }
  const changed = props.order.items.filter((item) => [...item.option_ids].sort().join() !== [...(options.value[item.id] ?? [])].sort().join())
  if (changed.length) body.items = changed.map((item) => ({ id: item.id, option_ids: options.value[item.id] ?? [] }))
  if (Object.keys(body).length) {
    await trackingUpdate(props.token, body)
    await props.refresh()
    showToast({ text: 'Commande modifiée' })
  }
  open.value = false
})
</script>

<template>
  <UiDialog v-model:open="open" title="Modifier ma commande" :text="`Au même prix, jusqu’à ${sayMoment(order.closes_at)}.`" sheet>
    <template #trigger><UiButton variant="secondary" block><Pencil :size="20" aria-hidden="true" />Modifier</UiButton></template>
    <form class="grid gap-4" @submit.prevent="save.run()">
      <fieldset v-if="sale && sale.slots.length > 1"><legend class="font-bold">Jour</legend><UiChoice v-for="slot in sale.slots" :key="slot.id" v-model="slotId" type="radio" name="jour" :value="slot.id" :label="saySlot(slot)" /></fieldset>
      <fieldset v-for="line in lines" :key="line.item.id" class="grid gap-2">
        <legend class="font-bold">{{ line.item.name }}</legend>
        <div v-for="group in line.groups" :key="group.id" role="radiogroup" :aria-label="group.name"><UiChoice v-for="option in group.options" :key="option.id" type="radio" :name="`${line.item.id}-${group.id}`" :value="option.id" :label="option.name" :model-value="options[line.item.id]?.find((id) => id === option.id) ?? ''" @update:model-value="pick(line.item.id, group, option.id)" /></div>
      </fieldset>
      <template v-if="order.mode === 'delivery'">
        <UiChoice v-model="moving" type="switch" label="Changer le lieu" />
        <template v-if="moving">
          <UiInput v-model="place.description" label="Où livrer ?" help="Portail bleu, en face de la pharmacie…" multiline :maxlength="300" :error="save.field('place.description')" />
          <PlaceLocateButton v-model="place.position" />
          <PlaceLandmarkPicker v-if="!place.position" v-model="place.landmark" label="Ou un repère connu, tout près" :error="save.field('place.landmark_id')" />
          <UiNotice v-if="save.field('place')" tone="error">{{ save.field('place') }}</UiNotice>
        </template>
      </template>
      <p class="text-help text-soft">Pour un choix plus cher ou une autre quantité, annulez puis recommandez.</p>
      <UiNotice v-if="save.message.value && !save.field('place')" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value" :disabled="moving && (place.description.trim().length < 3 || (!place.position && !place.landmark))">Enregistrer</UiButton>
    </form>
  </UiDialog>
</template>
