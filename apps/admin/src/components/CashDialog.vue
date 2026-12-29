<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: Les trois gestes de la caisse : contrôler, dire que nos fonds sont revenus, corriger un écart.
-->
<script setup lang="ts">
import { teamCashCheck, teamCashCorrect, teamCashRecover, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiMoneyInput, UiNotice, UiSegmented, money, showToast } from '@repas/ui'
import { computed, reactive } from 'vue'

const props = defineProps<{ doing: 'check' | 'recover' | 'correct'; advanced: number; refresh: () => Promise<unknown> }>()
const emit = defineEmits<{ close: [] }>()
const TITLES = { check: 'Contrôler la caisse', recover: 'Nos fonds sont revenus', correct: 'Corriger un écart' }
const form = reactive({ amount: props.doing === 'recover' ? props.advanced : null as number | null, cost: 0 as number | null, text: '', way: 'less' as 'less' | 'more' })
const save = useAction(async () => {
  const amount = form.amount ?? 0
  if (props.doing === 'check') {
    const { gap } = await teamCashCheck({ real_amount: amount, comment: form.text.trim() || undefined })
    showToast({ text: gap ? `Écart de ${money(gap)} noté.` : 'La caisse est juste.' })
  } else if (props.doing === 'recover') await teamCashRecover({ amount, cost: form.cost ?? 0, reference: form.text })
  else await teamCashCorrect({ account: 'aggregator', amount: form.way === 'less' ? -amount : amount, comment: form.text })
  await props.refresh()
  emit('close')
})
// Pour un contrôle, l'explication n'est demandée que s'il y a un écart
const ready = computed(() => form.amount !== null && (props.doing === 'check' || (form.amount > 0 && form.text.trim().length >= (props.doing === 'correct' ? 10 : 3))))
</script>

<template>
  <UiDialog :open="true" :title="TITLES[doing]" @update:open="emit('close')">
    <form class="grid gap-4" @submit.prevent="save.run()">
      <template v-if="doing === 'check'">
        <UiMoneyInput v-model="form.amount" label="Solde affiché chez FedaPay" :error="save.field('real_amount')" />
        <UiInput v-if="save.field('comment') || form.text" v-model="form.text" label="Explication" multiline :maxlength="500" :error="save.field('comment')" />
      </template>
      <template v-else-if="doing === 'recover'">
        <UiMoneyInput v-model="form.amount" label="Somme revenue" :help="`Avancé : ${money(advanced)}`" :error="save.field('amount')" />
        <UiMoneyInput v-model="form.cost" label="Frais pris par FedaPay" :error="save.field('cost')" />
        <UiInput v-model="form.text" label="Référence du retrait" :maxlength="80" :error="save.field('reference')" />
      </template>
      <template v-else>
        <UiSegmented v-model="form.way" label="Chez FedaPay, il y a" :options="[{ value: 'less', label: 'Moins que calculé' }, { value: 'more', label: 'Plus que calculé' }]" />
        <UiMoneyInput v-model="form.amount" label="Différence" help="Elle passe dans notre part, jamais dans celle d’une vendeuse." :error="save.field('amount')" />
        <UiInput v-model="form.text" label="Pourquoi" multiline :maxlength="500" :error="save.field('comment')" />
      </template>
      <UiNotice v-if="save.message.value && !save.field('comment')" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value" :disabled="!ready">Enregistrer</UiButton>
    </form>
  </UiDialog>
</template>
