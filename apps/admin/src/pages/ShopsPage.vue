<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Toutes les boutiques : chercher, voir les plats, suspendre ou rouvrir.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 00:14
-->
<script setup lang="ts">
import { teamShopsRestore, useAction, useTeamShopsIndex, type TeamShopsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiNotice, UiPill, UiTable, readablePhone, showToast, type Column } from '@repas/ui'
import { computed, ref } from 'vue'
import QueryState from '../components/QueryState.vue'
import ShopDishes from '../components/ShopDishes.vue'
import SuspendDialog from '../components/SuspendDialog.vue'
import { hasRole } from '../session'

type Shop = TeamShopsIndex200DataItem
const typed = ref('')
const q = ref('')
const { data, isPending, error, refetch } = useTeamShopsIndex(computed(() => ({ q: q.value || undefined })))
const chosen = ref<Shop | null>(null)
const suspending = ref(false)
const COLUMNS: Column<Shop>[] = [
  { key: 'name', label: 'Boutique' }, { key: 'person', label: 'Personne', value: (shop) => shop.person }, { key: 'phone', label: 'Numéro', value: (shop) => (shop.phone ? readablePhone(shop.phone) : null) },
  { key: 'city', label: 'Ville', value: (shop) => shop.city }, { key: 'status', label: 'État' },
]

const restore = useAction(async () => {
  await teamShopsRestore(chosen.value!.id)
  await done('Boutique rouverte')
})

/** Relit la liste, puis ferme la fiche. */
async function done(text: string): Promise<void> {
  await refetch()
  suspending.value = false
  chosen.value = null
  showToast({ text })
}
</script>

<template>
  <form role="search" class="flex flex-wrap items-end gap-3" @submit.prevent="q = typed.trim()"><UiInput v-model="typed" label="Nom ou numéro" type="search" class="grow" /><UiButton type="submit" variant="secondary">Chercher</UiButton></form>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Aucune boutique trouvée" @retry="refetch()">
    <UiTable caption="Boutiques" :columns="COLUMNS" :rows="data?.data ?? []">
      <template #name="{ row }"><UiButton variant="quiet" @click="chosen = row">{{ row.name }}</UiButton></template>
      <template #status="{ row }"><UiPill :state="row.status" /></template>
    </UiTable>
    <UiDialog :open="Boolean(chosen) && !suspending" :title="chosen?.name ?? ''" @update:open="chosen = null">
      <template v-if="chosen">
        <UiPill :state="chosen.status" /><p v-if="chosen.status_reason">{{ chosen.status_reason }}</p>
        <ShopDishes :shop-id="chosen.id" />
        <UiNotice v-if="restore.message.value" tone="error">{{ restore.message.value }}</UiNotice>
        <template v-if="hasRole()">
          <UiButton v-if="chosen.status === 'suspended'" :pending="restore.pending.value" @click="restore.run()">Rouvrir</UiButton>
          <UiButton v-else-if="chosen.status === 'approved'" variant="danger" @click="suspending = true">Suspendre</UiButton>
        </template>
      </template>
    </UiDialog>
    <SuspendDialog v-if="suspending && chosen" :shop-id="chosen.id" :name="chosen.name" @close="suspending = false" @done="done('Boutique suspendue')" />
  </QueryState>
</template>
