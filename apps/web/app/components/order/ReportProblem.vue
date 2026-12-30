<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Signaler un problème : quoi, une photo, et ce que le client veut.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { trackingClaimsStore, trackingPhotosStore, useAction, type TrackingShow200 } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiMoneyInput, UiNotice, UiPhotoPicker, money } from '@repas/ui'
import { CircleAlert } from '@lucide/vue'

type Kind = TrackingShow200['claim_types'][number]
const props = defineProps<{ token: string; types: readonly Kind[]; total: number; refresh: () => Promise<unknown> }>()
const open = ref(false)
const empty = () => ({ type: (props.types.length === 1 ? props.types[0]! : '') as Kind | '', description: '', wish: '' as '' | 'partial_refund' | 'full_refund' | 'new_dish', amount: null as number | null, photo: null as string | null })
const form = ref(empty())
const sending = ref(false)
watch(open, (now) => { if (now) { form.value = empty(); send.error.value = null } })
const isMissing = computed(() => form.value.type === 'not_received')
const wishes = computed(() => [
  ...(isMissing.value ? [] : [{ value: 'partial_refund', label: 'Une partie de mon argent' }]), { value: 'full_refund', label: `Tout mon argent, ${money(props.total)}` }, { value: 'new_dish', label: isMissing.value ? 'Mon plat' : 'Un autre plat' },
])
const send = useAction(async () => {
  const { type, description, wish, amount, photo } = form.value
  if (!type || !wish) return
  await trackingClaimsStore(props.token, { type, description, wish, amount: wish === 'partial_refund' ? amount : undefined, file_ids: photo ? [photo] : [] })
  await props.refresh()
  open.value = false
})
const ready = computed(() => form.value.type && form.value.wish && form.value.description.trim().length >= 5 && (form.value.wish !== 'partial_refund' || form.value.amount) && !sending.value)
</script>

<template>
  <UiDialog v-model:open="open" :title="types.length === 1 ? 'Je n’ai pas reçu mon plat' : 'Signaler un problème'" text="La vendeuse répond d’abord. Sinon, notre équipe décide." sheet>
    <template #trigger><UiButton variant="secondary" block><CircleAlert :size="20" aria-hidden="true" />{{ types.length === 1 ? 'Je n’ai pas reçu mon plat' : 'J’ai un problème' }}</UiButton></template>
    <form class="grid gap-4" @submit.prevent="send.run()">
      <fieldset v-if="types.length > 1"><legend class="font-bold">Que s’est-il passé ?</legend><UiChoice v-for="kind in types" :key="kind" v-model="form.type" type="radio" name="probleme" :value="kind" :label="CLAIM_WORDS[kind]" /></fieldset>
      <UiNotice v-if="form.type === 'food_poisoning'" tone="error">Vous allez mal ? Voyez vite un médecin. Nous arrêtons cette boutique le temps de vérifier.</UiNotice>
      <UiInput v-model="form.description" label="Expliquez" multiline :maxlength="1000" :error="send.field('description')" />
      <UiPhotoPicker v-if="!isMissing" v-model="form.photo" v-model:sending="sending" label="Une photo" help="Facultatif, mais elle aide à décider vite." :send="(file: File) => trackingPhotosStore(token, { file })" :error="send.field('file_ids')" />
      <fieldset><legend class="font-bold">Que voulez-vous ?</legend><UiChoice v-for="wish in wishes" :key="wish.value" v-model="form.wish" type="radio" name="souhait" :value="wish.value" :label="wish.label" /></fieldset>
      <UiMoneyInput v-if="form.wish === 'partial_refund'" v-model="form.amount" label="Combien ?" :error="send.field('amount')" />
      <UiNotice v-if="send.message.value && !send.field('amount')" tone="error">{{ send.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="send.pending.value" :disabled="!ready">Envoyer</UiButton>
    </form>
  </UiDialog>
</template>
