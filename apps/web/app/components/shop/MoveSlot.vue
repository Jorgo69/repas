<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Proposer une autre date pour un jour de vente. Chaque client accepte ou est remboursé.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopSalesDateChanges, useAction } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'
import { CalendarClock } from '@lucide/vue'

type Slot = { id: string; starts_at: string; ends_at: string }
const props = defineProps<{ saleId: string; slots: readonly Slot[]; refresh: () => Promise<unknown> }>()
const open = ref(false)
const form = reactive({ slot: '', date: '', from: '', to: '', reason: '' })
watch(open, (now) => {
  if (!now) return
  Object.assign(form, { slot: props.slots[0]?.id ?? '', date: '', reason: '' })
  move.error.value = null
})
// Mêmes heures que le jour déplacé : souvent, seul le jour change
watch(() => form.slot, (id) => {
  const slot = props.slots.find((one) => one.id === id)
  if (slot) Object.assign(form, { from: toLocal(slot.starts_at).time, to: toLocal(slot.ends_at).time })
})
const move = useAction(async () => {
  const { asked } = await myShopSalesDateChanges(props.saleId, { slot_id: form.slot, starts_at: fromLocal(form.date, form.from), ends_at: fromLocal(form.date, form.to), reason: form.reason })
  await props.refresh()
  open.value = false
  showToast({ text: asked ? `Question envoyée à ${asked} client${asked > 1 ? 's' : ''}` : 'Date changée' })
})
</script>

<template>
  <UiDialog v-model:open="open" title="Proposer une autre date" text="Vos clients acceptent, ou nous les remboursons." sheet>
    <template #trigger><UiButton variant="secondary" block><CalendarClock :size="20" aria-hidden="true" />Changer une date de remise</UiButton></template>
    <form class="grid gap-4" @submit.prevent="move.run()">
      <fieldset v-if="slots.length > 1"><legend class="font-bold">Quel jour ?</legend><UiChoice v-for="slot in slots" :key="slot.id" v-model="form.slot" type="radio" name="jour-a-changer" :value="slot.id" :label="saySlot(slot)" /></fieldset>
      <p v-else-if="slots[0]">À la place de {{ saySlot(slots[0]) }}</p>
      <UiInput v-model="form.date" type="date" label="Nouveau jour" :error="move.field('starts_at')" />
      <div class="grid grid-cols-2 gap-3"><UiInput v-model="form.from" type="time" label="De" /><UiInput v-model="form.to" type="time" label="À" /></div>
      <UiInput v-model="form.reason" label="Raison, lue par vos clients" multiline :maxlength="200" :error="move.field('reason')" />
      <UiNotice tone="wait">Un client qui refuse est remboursé en entier. Les frais de son paiement sont pour vous.</UiNotice>
      <UiNotice v-if="move.message.value && !move.field('reason') && !move.field('starts_at')" tone="error">{{ move.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="move.pending.value" :disabled="!form.date || !form.from || !form.to || form.reason.trim().length < 3">Demander à mes clients</UiButton>
    </form>
  </UiDialog>
</template>
