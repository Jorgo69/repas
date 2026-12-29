<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Une réclamation en entier, et la décision du support.
-->
<script setup lang="ts">
import { teamClaimsDecide, useAction, type TeamClaimsIndex200DataItem } from '@repas/contracts'
import { UiButton, UiDialog, UiInput, UiMoneyInput, UiNotice, UiPill, UiSegmented, money, readablePhone } from '@repas/ui'
import { computed, reactive } from 'vue'
import { CLAIM_TYPES } from '../claims'

const props = defineProps<{ claim: TeamClaimsIndex200DataItem; refresh: () => Promise<unknown> }>()
const emit = defineEmits<{ close: [] }>()
const isOpen = computed(() => ['reported', 'to_decide'].includes(props.claim.status))
// Un plat jamais remis se rembourse en entier
const mustBeAll = computed(() => !['delivered', 'customer_absent', 'cancelled'].includes(props.claim.order_status))
const form = reactive({ decision: 'refund' as 'refund' | 'new_dish' | 'refuse', amount: (mustBeAll.value ? props.claim.total : props.claim.wished_amount) as number | null, reason: '' })
const WISHES = { partial_refund: 'une partie de son argent', full_refund: 'tout son argent', new_dish: 'un autre plat' }
const PROOFS = { code: 'remis avec le code du client', declared: 'déclaré remis, sans code' }
const save = useAction(async () => {
  await teamClaimsDecide(props.claim.id, { decision: form.decision, amount: form.decision === 'refund' ? form.amount : undefined, reason: form.reason })
  await props.refresh()
  emit('close')
})
</script>

<template>
  <UiDialog :open="true" :title="`${CLAIM_TYPES[claim.type]}, ${claim.reference}`" @update:open="emit('close')">
    <p class="flex flex-wrap items-center gap-2"><UiPill :state="claim.order_status" /><span v-if="claim.delivery_proof">{{ PROOFS[claim.delivery_proof] }}</span></p>
    <p>{{ claim.items.map((item) => `${item.quantity} ${item.name}${item.options.length ? ` (${item.options.join(', ')})` : ''}`).join(', ') }}, {{ money(claim.total) }} payés</p>
    <section class="grid gap-1">
      <h3 class="font-bold">{{ claim.name }}, {{ readablePhone(claim.customer_phone) }}</h3><p>{{ claim.description }}</p><p class="text-soft">Veut {{ WISHES[claim.wish] }}{{ claim.wish === 'partial_refund' ? `, ${money(claim.wished_amount ?? 0)}` : '' }}. Commandes payées : {{ claim.customer_history.orders }}, réclamations : {{ claim.customer_history.claims }}.</p>
      <a v-for="(photo, i) in claim.photos" :key="photo" :href="photo" target="_blank" rel="noopener"><img :src="photo" :alt="`Photo ${i + 1} du client`" class="max-h-60 rounded-control" /></a>
    </section>
    <section class="grid gap-1"><h3 class="font-bold">{{ claim.shop_name }}{{ claim.shop_phone ? `, ${readablePhone(claim.shop_phone)}` : '' }}</h3><p>{{ claim.shop_answer ?? 'N’a pas répondu.' }}</p><p class="text-soft">Commandes payées : {{ claim.shop_history.orders }}, réclamations : {{ claim.shop_history.claims }}.</p></section>
    <p v-if="claim.decision_reason"><b>Décision :</b> {{ claim.decision_reason }}</p>
    <form v-if="isOpen" class="grid gap-4" @submit.prevent="save.run()">
      <UiSegmented v-model="form.decision" label="Décision" :options="[{ value: 'refund', label: 'Rembourser' }, { value: 'new_dish', label: 'Autre plat' }, { value: 'refuse', label: 'Refuser' }]" />
      <UiMoneyInput v-if="form.decision === 'refund'" v-model="form.amount" label="Somme rendue" :help="mustBeAll ? 'Le plat n’est pas remis : tout se rend.' : `${money(claim.max_refund)} au plus, retenus sur ses gains.`" :error="save.field('amount')" />
      <UiInput v-model="form.reason" label="Raison, lue par les deux" multiline :maxlength="500" :error="save.field('reason')" />
      <UiNotice v-if="save.message.value && !save.field('amount')" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value" :disabled="form.reason.trim().length < 3 || (form.decision === 'refund' && !form.amount)">Décider</UiButton>
    </form>
  </UiDialog>
</template>
