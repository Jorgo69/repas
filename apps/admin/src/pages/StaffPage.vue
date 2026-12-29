<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Membres de l'équipe : ajout, rôles, accès coupé, code à refaire.
-->
<script setup lang="ts">
import { teamStaffStore, teamStaffUpdate, useAction, useTeamStaffIndex, type TeamStaffIndex200DataItem, type TeamStaffStoreBody } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiNotice, UiPill, UiTable, showToast } from '@repas/ui'
import { reactive, ref } from 'vue'
import QueryState from '../components/QueryState.vue'

type Member = TeamStaffIndex200DataItem
const ROLES = [['admin', 'Administrateur'], ['verification', 'Vérification'], ['finance', 'Finance'], ['support', 'Support'], ['catalog', 'Catalogue']] as const
const roleName = (role: string) => ROLES.find(([key]) => key === role)?.[1] ?? role

const { data, isPending, error, refetch } = useTeamStaffIndex()
const open = ref(false)
const editing = ref<Member | null>(null)
const form = reactive({ name: '', email: '', password: '', roles: [] as string[], active: true, resetCode: false })

/** Ouvre la fiche, vide pour un nouveau membre. */
function edit(person: Member | null): void {
  save.error.value = null
  editing.value = person
  Object.assign(form, { name: person?.name ?? '', email: person?.email ?? '', password: '', roles: [...(person?.roles ?? [])], active: person?.status !== 'disabled', resetCode: false })
  open.value = true
}

const save = useAction(async () => {
  const roles = form.roles as TeamStaffStoreBody['roles']
  if (editing.value) {
    await teamStaffUpdate(editing.value.id, { name: form.name, roles, status: form.active ? 'active' : 'disabled', reset_code: form.resetCode, ...(form.password && { password: form.password }) })
  } else {
    await teamStaffStore({ name: form.name, email: form.email, password: form.password, roles })
  }
  await refetch()
  open.value = false
  showToast({ text: 'Membre enregistré' })
})
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <div><UiButton @click="edit(null)">Ajouter un membre</UiButton></div>
    <UiTable caption="Membres de l'équipe" :rows="data?.data ?? []" :columns="[{ key: 'name', label: 'Nom', value: (r) => r.name }, { key: 'email', label: 'Email', value: (r) => r.email }, { key: 'roles', label: 'Rôles', value: (r) => r.roles.map(roleName).join(', ') }, { key: 'status', label: 'Accès' }, { key: 'act', label: 'Action', end: true }]">
      <template #status="{ row }"><UiPill :tone="row.status === 'active' ? 'ok' : 'error'">{{ row.status === 'active' ? 'Ouvert' : 'Coupé' }}</UiPill></template>
      <template #act="{ row }"><UiButton variant="quiet" :label="`Modifier ${row.name}`" @click="edit(row)">Modifier</UiButton></template>
    </UiTable>
    <UiDialog v-model:open="open" :title="editing?.name ?? 'Nouveau membre'">
      <form class="grid gap-4" @submit.prevent="save.run()">
        <UiInput v-model="form.name" label="Nom" :error="save.field('name')" />
        <UiInput v-if="!editing" v-model="form.email" label="Email" type="email" autocomplete="off" :error="save.field('email')" />
        <UiInput v-model="form.password" :label="editing ? 'Nouveau mot de passe' : 'Mot de passe'" :optional="Boolean(editing)" type="password" autocomplete="new-password" help="12 caractères au moins." :error="save.field('password')" />
        <fieldset><legend class="font-semibold">Rôles</legend><UiChoice v-for="[role, label] in ROLES" :key="role" v-model="form.roles" :value="role" :label /></fieldset>
        <template v-if="editing">
          <UiChoice v-model="form.active" type="switch" label="Accès ouvert" />
          <UiChoice v-model="form.resetCode" type="switch" label="Refaire le code" help="Téléphone perdu : un nouveau code sera donné." />
        </template>
        <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="save.pending.value">Enregistrer</UiButton>
      </form>
    </UiDialog>
  </QueryState>
</template>
