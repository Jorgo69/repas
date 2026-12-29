<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Choix proposés au client pour un plat : groupes, suppléments, choix obligatoire ou non.
-->
<script setup lang="ts">
import { contactWarning } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiCounter, UiInput, UiMoneyInput } from '@repas/ui'
import { Trash2 } from '@lucide/vue'

export interface Group { id?: string; name: string; min_choices: number; max_choices: number; options: { id?: string; name: string; extra_price: number }[] }
defineProps<{ field: (name: string) => string | null }>()
const groups = defineModel<Group[]>({ required: true })

/** Un minimum plus grand que ce qui reste bloquerait le client. */
function fit(group: Group): void {
  group.max_choices = Math.min(group.max_choices, Math.max(1, group.options.length))
  group.min_choices = Math.min(group.min_choices, group.max_choices)
}

/** Enlève un choix ; un groupe vide disparaît. */
function remove(g: number, o: number): void {
  const group = groups.value[g]!
  group.options.splice(o, 1)
  if (group.options.length) fit(group)
  else groups.value.splice(g, 1)
}
</script>

<template>
  <UiCard v-for="(group, g) in groups" :key="g" class="grid gap-4" role="group" :aria-label="group.name || `Groupe ${g + 1}`">
    <div class="grid grid-cols-[1fr_auto] items-end gap-2">
      <UiInput v-model="group.name" label="Nom du groupe" :maxlength="60" :error="field(`option_groups.${g}.name`) ?? contactWarning(group.name)" />
      <UiButton variant="quiet" icon :label="`Enlever le groupe ${group.name}`" @click="groups.splice(g, 1)"><Trash2 :size="20" aria-hidden="true" /></UiButton>
    </div>
    <ul class="grid gap-3">
      <li v-for="(option, o) in group.options" :key="o" class="grid grid-cols-[1fr_7.5rem_auto] items-end gap-2">
        <UiInput v-model="option.name" :label="`Choix ${o + 1}`" :maxlength="60" :error="field(`option_groups.${g}.options.${o}.name`) ?? contactWarning(option.name)" />
        <UiMoneyInput :model-value="option.extra_price" label="En plus" :error="field(`option_groups.${g}.options.${o}.extra_price`)" @update:model-value="option.extra_price = $event ?? 0" />
        <UiButton variant="quiet" icon :label="`Enlever ${option.name || `le choix ${o + 1}`}`" @click="remove(g, o)"><Trash2 :size="20" aria-hidden="true" /></UiButton>
      </li>
    </ul>
    <UiButton variant="secondary" :disabled="group.options.length >= 30" @click="group.options.push({ name: '', extra_price: 0 })">Ajouter un choix</UiButton>
    <UiChoice type="switch" label="Le client doit choisir" :model-value="group.min_choices > 0" @update:model-value="group.min_choices = $event ? 1 : 0" />
    <UiCounter v-model="group.max_choices" label="Nombre de choix possibles" :min="Math.max(1, group.min_choices)" :max="Math.max(1, group.options.length)" />
    <p v-if="field(`option_groups.${g}.min_choices`)" class="text-help font-semibold text-error">{{ field(`option_groups.${g}.min_choices`) }}</p>
  </UiCard>
  <UiButton variant="secondary" :disabled="groups.length >= 10" @click="groups.push({ name: '', min_choices: 0, max_choices: 1, options: [{ name: '', extra_price: 0 }] })">Ajouter un groupe de choix</UiButton>
</template>
