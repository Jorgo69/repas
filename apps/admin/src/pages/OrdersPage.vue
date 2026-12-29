<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Commandes : retrouver par référence, nom ou numéro, et voir tout ce qui s'est passé.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 00:14
-->
<script setup lang="ts">
import { teamOrdersCancel, useTeamOrdersIndex, type TeamOrdersIndex200DataItem } from '@repas/contracts'
import { UiButton, UiChoice, UiDialog, UiInput, UiPill, UiTable, money, readablePhone, showToast, type Column } from '@repas/ui'
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import QueryState from '../components/QueryState.vue'
import ReasonDialog from '../components/ReasonDialog.vue'
import { fullDate } from '../dates'
import { hasRole } from '../session'

type Order = TeamOrdersIndex200DataItem
const typed = ref('')
const q = ref('')
/** Payées, mais toujours pas remises un jour après */
const left = ref(useRoute().query.reste === '1')
const { data, isPending, error, refetch } = useTeamOrdersIndex(computed(() => ({ q: q.value || undefined, left: left.value ? '1' as const : undefined })))
const chosen = ref<Order | null>(null)
const cancelling = ref(false)
/** Une commande payée et pas encore remise peut s'annuler. */
const canCancel = computed(() => hasRole('support') && ['paid', 'preparing', 'on_the_way', 'ready_for_pickup'].includes(chosen.value?.status ?? ''))

/** Annule et rembourse tout, puis relit la liste. */
async function cancel(reason: string): Promise<void> {
  await teamOrdersCancel(chosen.value!.id, { reason })
  await refetch()
  chosen.value = null
  showToast({ text: 'Commande annulée, remboursement à envoyer' })
}
const ACTORS: Record<string, string> = { customer: 'client', shop: 'vendeuse', courier: 'livreur', staff: 'équipe', system: 'automatique' }
const PAYMENTS: Record<string, string> = { started: 'en attente', confirmed: 'reçu', expired: 'jamais payé', amount_mismatch: 'somme différente', late: 'trop tard', double: 'en double', amount: 'à vérifier', fees: 'frais différents' }
const COLUMNS: Column<Order>[] = [
  { key: 'reference', label: 'Commande' }, { key: 'shop', label: 'Boutique', value: (order) => order.shop_name }, { key: 'customer', label: 'Client', value: (order) => order.customer_name },
  { key: 'slot', label: 'Remise', value: (order) => fullDate(order.slot_starts_at) }, { key: 'total', label: 'Total', value: (order) => money(order.amounts.total) }, { key: 'status', label: 'État' },
]
</script>

<template>
  <form role="search" class="flex flex-wrap items-end gap-3" @submit.prevent="q = typed.trim()"><UiInput v-model="typed" label="Référence, nom ou numéro" type="search" class="grow" /><UiButton type="submit" variant="secondary">Chercher</UiButton></form>
  <UiChoice v-model="left" type="switch" label="Payées, jamais remises" class="max-w-100" />
  <QueryState :pending="isPending" :error :empty="!data?.data.length" empty-text="Aucune commande trouvée" @retry="refetch()">
    <UiTable caption="Commandes" :columns="COLUMNS" :rows="data?.data ?? []">
      <template #reference="{ row }"><UiButton variant="quiet" @click="chosen = row">{{ row.reference }}</UiButton></template>
      <template #status="{ row }"><UiPill :state="row.status" /></template>
    </UiTable>
    <UiDialog :open="Boolean(chosen) && !cancelling" :title="chosen?.reference ?? ''" @update:open="chosen = null">
      <template v-if="chosen">
        <p><b>{{ chosen.customer_name }}</b>, {{ readablePhone(chosen.customer_phone) }}</p>
        <ul><li v-for="(item, i) in chosen.items" :key="i">{{ item.quantity }} {{ item.name }}<span v-if="item.options.length" class="text-soft">, {{ item.options.join(', ') }}</span></li></ul>
        <p>Plats {{ money(chosen.amounts.dishes) }}, livraison {{ money(chosen.amounts.delivery) }}, frais {{ money(chosen.amounts.payment_fee) }}, <b>total {{ money(chosen.amounts.total) }}</b></p>
        <h3 class="font-bold">Paiements</h3>
        <ul><li v-for="payment in chosen.payments" :key="payment.reference">{{ payment.reference }} : {{ money(payment.amount) }}, {{ PAYMENTS[payment.issue ?? payment.status] }}</li><li v-if="!chosen.payments.length">Aucun</li></ul>
        <h3 class="font-bold">Historique</h3>
        <ol class="grid gap-1"><li v-for="(step, i) in chosen.steps" :key="i" class="flex flex-wrap items-center gap-2"><UiPill :state="step.status" /><span>{{ fullDate(step.at) }}, {{ ACTORS[step.actor] }}{{ step.reason ? ` : ${step.reason}` : '' }}</span></li></ol>
        <UiButton v-if="canCancel" variant="danger" @click="cancelling = true">Annuler et rembourser</UiButton>
      </template>
    </UiDialog>
    <ReasonDialog v-model:open="cancelling" title="Annuler et rembourser" action="Annuler la commande" help="Le client et la vendeuse lisent cette raison. Le client est remboursé en entier." :submit="cancel" />
  </QueryState>
</template>
