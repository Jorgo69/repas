<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:13
  @ Description: Plats d'une boutique, avec de quoi en masquer un.
-->
<script setup lang="ts">
import { teamDishesHide, useTeamShopsDishes } from '@repas/contracts'
import { UiButton, UiDishRow } from '@repas/ui'
import { ref } from 'vue'
import { hasRole } from '../session'
import QueryState from './QueryState.vue'
import ReasonDialog from './ReasonDialog.vue'

const props = defineProps<{ shopId: string }>()
const { data, isPending, error, refetch } = useTeamShopsDishes(() => props.shopId)
const hiding = ref('')
const open = ref(false)

/** Masque le plat choisi. */
async function hide(reason: string): Promise<void> {
  await teamDishesHide(hiding.value, { reason })
  await refetch()
}
</script>

<template>
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Pas encore de plat" @retry="refetch()">
    <ul class="grid gap-2">
      <li v-for="dish in data?.data" :key="dish.id" class="grid gap-1">
        <UiDishRow :name="dish.name" :price="dish.price" :photo="dish.photo" :details="dish.status === 'hidden_by_team' ? 'Masqué' : dish.description ?? undefined" />
        <UiButton v-if="dish.status === 'active' && hasRole('support')" variant="quiet" :label="`Masquer ${dish.name}`" @click="hiding = dish.id; open = true">Masquer</UiButton>
      </li>
    </ul>
    <ReasonDialog v-model:open="open" title="Masquer ce plat" action="Masquer" :submit="hide" />
  </QueryState>
</template>
