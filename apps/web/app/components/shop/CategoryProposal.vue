<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Propose une catégorie qui manque ; l'équipe décide.
-->
<script setup lang="ts">
import { contactWarning, myShopCategoryProposalsStore, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice, showToast } from '@repas/ui'

const open = ref(false)
const name = ref('')
const propose = useAction(async () => {
  await myShopCategoryProposalsStore({ name: name.value })
  open.value = false
  name.value = ''
  showToast({ text: 'Merci. Choisissez la plus proche en attendant.' })
})
</script>

<template>
  <UiButton variant="quiet" @click="open = true">Ma catégorie n’est pas là</UiButton>
  <UiDialog v-model:open="open" title="Proposer une catégorie" text="Notre équipe la vérifie.">
    <UiInput v-model="name" label="Nom de la catégorie" :maxlength="60" :error="propose.field('name') ?? contactWarning(name)" />
    <UiNotice v-if="propose.message.value && !propose.field('name')" tone="error">{{ propose.message.value }}</UiNotice>
    <UiButton block :pending="propose.pending.value" :disabled="name.trim().length < 2" @click="propose.run()">Proposer</UiButton>
  </UiDialog>
</template>
