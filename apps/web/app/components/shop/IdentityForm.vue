<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Pièce d'identité, nom écrit dessus et accord sur les règles.
-->
<script setup lang="ts">
import { myShopIdentity, useAction } from '@repas/contracts'
import { UiButton, UiChoice, UiInput, UiNotice, UiPhotoPicker, isBlurry } from '@repas/ui'

const emit = defineEmits<{ done: [] }>()
const { send } = usePhoto('identity')
const form = reactive({ file_id: null as string | null, full_name: '', accept_terms: false })
const blurry = ref(false)

/** Prévient si la photo est floue, puis l'envoie : la personne décide. */
async function sendCard(file: File): ReturnType<typeof send> {
  blurry.value = await isBlurry(file)
  return send(file)
}

const save = useAction(async () => {
  await myShopIdentity({ file_id: form.file_id ?? '', full_name: form.full_name, accept_terms: true })
  emit('done')
})
</script>

<template>
  <form class="grid gap-4" @submit.prevent="save.run()">
    <UiPhotoPicker v-model="form.file_id" label="Photo de votre pièce" help="Carte d’identité, CIP, passeport ou permis. Tout le texte doit se lire." :send="sendCard" :error="save.field('file_id')" />
    <UiNotice v-if="blurry" tone="wait">La photo semble floue. Reprenez-la à la lumière, sans bouger.</UiNotice>
    <UiInput v-model="form.full_name" label="Nom écrit sur la pièce" autocomplete="name" :maxlength="80" :error="save.field('full_name')" />
    <UiChoice v-model="form.accept_terms" label="J’accepte les règles de vente" />
    <a href="/conditions-vendeur" target="_blank" class="flex min-h-12 w-fit items-center font-semibold text-link">Lire les règles, 2 minutes</a>
    <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="save.pending.value" :disabled="!form.file_id || !form.full_name || !form.accept_terms">Envoyer ma pièce</UiButton>
  </form>
</template>
