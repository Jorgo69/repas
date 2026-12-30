<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Fiche d'un plat modèle. Les choix s'écrivent une ligne par choix, avec le supplément après « + ».
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { teamDishTemplatesStore, teamDishTemplatesUpdate, useAction, type TeamDishTemplatesIndex200DataItem } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiMoneyInput, UiNotice, UiSelect } from '@repas/ui'
import { reactive } from 'vue'
import { readOptions, writeOptions } from '../options'

const props = defineProps<{ template: TeamDishTemplatesIndex200DataItem | null; categories: { id: string; name: string }[] }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const form = reactive({
  name: props.template?.name ?? '', category_id: props.template?.category_id ?? '', suggested_price: props.template?.suggested_price ?? null,
  groups: (props.template?.option_groups ?? []).map((group) => ({ name: group.name, required: group.min_choices > 0, max: String(group.max_choices), options: writeOptions(group.options) })),
})
const save = useAction(async () => {
  const body = {
    name: form.name, category_id: form.category_id, suggested_price: form.suggested_price,
    option_groups: form.groups.map((group) => ({ name: group.name, min_choices: group.required ? 1 : 0, max_choices: Number(group.max) || 1, options: readOptions(group.options) })),
  }
  await (props.template ? teamDishTemplatesUpdate(props.template.id, body) : teamDishTemplatesStore(body))
  emit('saved')
  emit('close')
})
</script>

<template>
  <UiDialog :open="true" :title="template ? template.name : 'Nouveau plat modèle'" @update:open="emit('close')">
    <form class="grid gap-4" @submit.prevent="save.run()">
      <UiInput v-model="form.name" label="Nom" :maxlength="80" :error="save.field('name')" />
      <UiSelect v-model="form.category_id" label="Catégorie" :options="categories.map((one) => ({ value: one.id, label: one.name }))" :error="save.field('category_id')" />
      <UiMoneyInput v-model="form.suggested_price" label="Prix conseillé" optional :error="save.field('suggested_price')" />
      <fieldset v-for="(group, g) in form.groups" :key="g" class="grid gap-3 border-t border-line pt-3">
        <legend class="sr-only">Groupe {{ g + 1 }}</legend>
        <UiInput v-model="group.name" label="Nom du groupe" :maxlength="60" :error="save.field(`option_groups.${g}.name`)" />
        <UiInput v-model="group.options" label="Choix, un par ligne" help="Avec un supplément : Poulet + 500" multiline :error="save.field(`option_groups.${g}.options`) ?? save.field(`option_groups.${g}.min_choices`)" />
        <UiInput v-model="group.max" label="Choix au maximum" inputmode="numeric" only="digits" :error="save.field(`option_groups.${g}.max_choices`)" />
        <UiChoice v-model="group.required" type="switch" label="Le client doit choisir" />
        <UiButton variant="quiet" @click="form.groups.splice(g, 1)">Enlever ce groupe</UiButton>
      </fieldset>
      <UiButton variant="secondary" @click="form.groups.push({ name: '', required: false, max: '1', options: '' })">Ajouter un groupe</UiButton>
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value">Enregistrer</UiButton>
    </form>
  </UiDialog>
</template>
