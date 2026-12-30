<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 15:49
  @ Description: Une vendeuse propose un repère qui manque. Il sert une fois validé par l'équipe.
-->
<script setup lang="ts">
import { myShopLandmarkRequestsStore, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'
import { MapPinPlus } from '@lucide/vue'
import type { Position } from './LocateButton.vue'

const props = defineProps<{ name?: string }>()
const emit = defineEmits<{ sent: [] }>()
const open = ref(false)
const form = reactive({ name: '', note: '', position: null as Position | null })
// Le nom déjà tapé dans la recherche est repris
watch(open, (now) => { if (now) { Object.assign(form, { name: props.name ?? '', note: '', position: null }); send.error.value = null } })
const send = useAction(async () => {
  await myShopLandmarkRequestsStore({ name: form.name.trim(), note: form.note.trim(), ...form.position })
  open.value = false
  showToast({ text: 'Repère proposé, merci' })
  emit('sent')
})
</script>

<template>
  <UiDialog v-model:open="open" title="Proposer un repère" text="Notre équipe vérifie le lieu, puis tout le monde peut le choisir." sheet>
    <template #trigger><UiButton variant="secondary" block><MapPinPlus :size="20" aria-hidden="true" />Proposer un repère</UiButton></template>
    <form class="grid gap-4" @submit.prevent="send.run()">
      <UiInput v-model="form.name" label="Nom du lieu" placeholder="Pharmacie Les Archanges" :maxlength="100" :error="send.field('name')" />
      <UiInput v-model="form.note" label="Où est-ce ?" help="Le quartier, la rue, ce qu’il y a en face." multiline :maxlength="300" :error="send.field('note')" />
      <div class="grid gap-2"><PlaceLocateButton v-model="form.position" /><p class="text-help text-soft">Facultatif, seulement si vous êtes sur place.</p></div>
      <UiNotice v-if="send.message.value && !send.field('name') && !send.field('note')" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="send.pending.value" :disabled="form.name.trim().length < 3 || form.note.trim().length < 5">Envoyer</UiButton>
    </form>
  </UiDialog>
</template>
