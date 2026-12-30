<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Recommander en un clic : le panier se remplit tout seul, il ne reste qu'à payer.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import type { TrackingShow200 } from '@repas/contracts'
import { UiButton } from '@repas/ui'
import { RotateCcw } from '@lucide/vue'

const props = defineProps<{ reorder: NonNullable<TrackingShow200['reorder']> }>()
const { baskets } = useBaskets()
/** Remplace le panier de cette vente, puis ouvre la page pour payer. */
function again(): Promise<unknown> | unknown {
  const items: CartItem[] = props.reorder.items.map((item) => ({ ...item, option_ids: [...item.option_ids] }))
  baskets.value = { ...baskets.value, [props.reorder.slug]: items }
  return navigateTo(`/vente/${props.reorder.slug}/commander`)
}
</script>

<template>
  <div class="grid gap-1"><UiButton block @click="again"><RotateCcw :size="20" aria-hidden="true" />Recommander la même chose</UiButton><p v-if="reorder.is_partial" class="text-center text-help text-soft">Un de vos plats n’est pas au menu cette fois.</p></div>
</template>
