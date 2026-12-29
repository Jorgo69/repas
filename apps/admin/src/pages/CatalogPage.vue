<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Catégories proposées par les vendeuses, catégories actives et plats modèles.
-->
<script setup lang="ts">
import { teamCategoriesStore, teamCategoriesUpdate, teamDishTemplatesUpdate, useAction, useTeamCategoriesIndex, useTeamDishTemplatesIndex, type TeamDishTemplatesIndex200DataItem } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, UiPill, money, showToast } from '@repas/ui'
import { computed, ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import TemplateDialog from '../components/TemplateDialog.vue'

const { data, isPending, error, refetch } = useTeamCategoriesIndex()
const templates = useTeamDishTemplatesIndex()
const proposed = computed(() => data.value?.data.filter((one) => one.status === 'proposed') ?? [])
const others = computed(() => data.value?.data.filter((one) => one.status === 'active' || one.status === 'hidden') ?? [])
const name = ref('')
const editing = ref<TeamDishTemplatesIndex200DataItem | 'new' | null>(null)

const change = useAction(async (id: string, status: 'active' | 'refused' | 'hidden') => { await teamCategoriesUpdate(id, { status }); await refetch() })
const add = useAction(async () => {
  await teamCategoriesStore({ name: name.value })
  await refetch()
  name.value = ''
  showToast({ text: 'Catégorie ajoutée' })
})
const toggle = useAction(async (template: TeamDishTemplatesIndex200DataItem) => { await teamDishTemplatesUpdate(template.id, { is_active: !template.is_active }); await templates.refetch() })
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiNotice v-if="change.message.value ?? toggle.message.value" tone="error">{{ change.message.value ?? toggle.message.value }}</UiNotice>
    <section v-if="proposed.length" class="grid gap-2">
      <h2 class="text-sub font-bold">Proposées par les vendeuses</h2>
      <UiCard v-for="one in proposed" :key="one.id" class="flex flex-wrap items-center gap-3"><b class="grow">{{ one.name }}</b><UiButton :label="`Accepter ${one.name}`" :action="() => change.run(one.id, 'active')">Accepter</UiButton><UiButton variant="danger" :label="`Refuser ${one.name}`" :action="() => change.run(one.id, 'refused')">Refuser</UiButton></UiCard>
    </section>
    <section class="grid gap-2">
      <h2 class="text-sub font-bold">Catégories</h2>
      <UiCard flush><div v-for="one in others" :key="one.id" class="flex items-center gap-3 border-b border-line px-3.5 last:border-0"><span class="grow">{{ one.name }}</span><UiPill v-if="one.status === 'hidden'">Masquée</UiPill><UiButton variant="quiet" :label="`${one.status === 'active' ? 'Masquer' : 'Montrer'} ${one.name}`" :action="() => change.run(one.id, one.status === 'active' ? 'hidden' : 'active')">{{ one.status === 'active' ? 'Masquer' : 'Montrer' }}</UiButton></div></UiCard>
      <form class="flex flex-wrap items-end gap-3" @submit.prevent="add.run()"><UiInput v-model="name" label="Nouvelle catégorie" :maxlength="60" :error="add.field('name')" /><UiButton type="submit" variant="secondary" :pending="add.pending.value">Ajouter</UiButton></form>
    </section>
    <section class="grid gap-2">
      <h2 class="text-sub font-bold">Plats modèles</h2>
      <UiCard flush><div v-for="one in templates.data.value?.data" :key="one.id" class="flex flex-wrap items-center gap-3 border-b border-line px-3.5 last:border-0"><span class="grow">{{ one.name }}<span class="block text-help text-soft">{{ one.option_groups.map((group) => group.name).join(', ') }}</span></span><UiPill v-if="!one.is_active">Retiré</UiPill><span v-if="one.suggested_price" class="tabular-nums">{{ money(one.suggested_price) }}</span><UiButton variant="quiet" :label="`Changer ${one.name}`" @click="editing = one">Changer</UiButton><UiButton variant="quiet" :label="`${one.is_active ? 'Retirer' : 'Remettre'} ${one.name}`" :action="() => toggle.run(one)">{{ one.is_active ? 'Retirer' : 'Remettre' }}</UiButton></div></UiCard>
      <UiButton variant="secondary" @click="editing = 'new'">Ajouter un modèle</UiButton>
    </section>
    <TemplateDialog v-if="editing" :template="editing === 'new' ? null : editing" :categories="others" @close="editing = null" @saved="templates.refetch()" />
  </QueryState>
</template>
