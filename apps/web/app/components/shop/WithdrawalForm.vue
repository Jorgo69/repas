<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Demande d'argent : elle voit les frais et la somme exacte reçue avant de confirmer.
-->
<script setup lang="ts">
import { myShopWithdrawalsStore, useAction } from '@repas/contracts'
import { UiButton, UiMoneyInput, UiNotice, money } from '@repas/ui'

const props = defineProps<{ available: number; min: number; fee: number; hours: number; account: { last4: string; holder_name: string } }>()
const emit = defineEmits<{ done: [] }>()
// Tout son argent par défaut : c'est le cas le plus courant
const amount = ref<number | null>(props.available)
const problem = computed(() => {
  if (amount.value === null) return null
  if (amount.value > props.available) return `Vous avez ${money(props.available)} disponibles.`
  return amount.value < props.min ? `Minimum ${money(props.min)}.` : null
})
const save = useAction(async () => {
  await myShopWithdrawalsStore({ amount: amount.value ?? 0 })
  emit('done')
})
</script>

<template>
  <form class="grid gap-4" @submit.prevent="save.run()">
    <UiMoneyInput v-model="amount" label="Montant" :help="`Disponible : ${money(available)}`" :error="problem ?? save.field('amount')" />
    <dl v-if="amount && !problem" class="grid gap-1">
      <div class="flex justify-between gap-3"><dt>Frais d’envoi</dt><dd class="tabular-nums">{{ money(fee) }}</dd></div>
      <div class="flex justify-between gap-3 text-sub font-bold"><dt>Vous recevrez</dt><dd class="tabular-nums">{{ money(amount - fee) }}</dd></div>
    </dl>
    <p>Sur le numéro •• {{ account.last4 }}, {{ account.holder_name }}, sous {{ hours }} h.</p>
    <UiNotice v-if="save.message.value && !save.field('amount')" tone="error">{{ save.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="save.pending.value" :disabled="!amount || Boolean(problem)">Confirmer</UiButton>
  </form>
</template>
