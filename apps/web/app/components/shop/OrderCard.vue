<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Une commande côté vendeuse : le client, ses plats, et la remise.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopOrdersAct, useAction } from '@repas/contracts'
import { UiButton, UiCard, UiCodeInput, UiDialog, UiNotice, UiPill, readablePhone } from '@repas/ui'
import { Check, HandHeart, MapPin, Phone, ReceiptText } from '@lucide/vue'

const props = defineProps<{ order: ShopOrder; courier?: string }>()
const emit = defineEmits<{ changed: [] }>()
const handing = ref(false)
const code = ref('')
const PROBLEMS = { not_found: 'Le livreur n’a pas trouvé le lieu.', accident: 'Plat renversé ou panne.', other: 'Le livreur a un problème.' }

const act = useAction(async (action: 'ready' | 'handover' | 'absent' | 'called' | 'unblock-code', withCode?: string) => {
  await myShopOrdersAct(props.order.id, action, { code: withCode ?? null })
  handing.value = false
  emit('changed')
})
/** Un code faux s'efface : on le retape sans rien enlever. */
async function check(typed: string): Promise<void> {
  if (!(await act.run('handover', typed))) code.value = ''
}
</script>

<template>
  <UiCard class="grid gap-2 lg:p-5">
    <div class="flex items-start justify-between gap-3"><b>{{ order.name }}</b><UiPill :state="order.status" /></div>
    <ul><li v-for="(item, i) in order.items" :key="i"><b>{{ item.quantity }} {{ item.name }}</b><span v-if="item.options.length" class="text-soft">, {{ item.options.join(', ') }}</span></li></ul>
    <IconLine v-if="order.place" :icon="MapPin">{{ order.place.description }}{{ order.place.landmark ? `, près de ${order.place.landmark}` : '' }}</IconLine>
    <IconLine :icon="ReceiptText" class="text-soft">{{ order.reference }}{{ courier ? `, avec ${courier}` : '' }}</IconLine>
    <UiNotice v-if="order.problem" tone="error">{{ PROBLEMS[order.problem] }} Appelez le client, ou confiez la commande à une autre personne.</UiNotice>
    <UiNotice v-if="order.call_requested" tone="wait">Ce client demande que vous l’appeliez. <button type="button" class="min-h-12 font-semibold underline" @click="act.run('called')">C’est fait</button></UiNotice>
    <UiNotice v-if="order.date_pending" tone="wait">Ce client n’a pas encore accepté la nouvelle date. Ne cuisinez pas pour lui.</UiNotice>
    <div v-if="isRunning(order)" class="flex flex-wrap gap-2">
      <UiButton v-if="order.phone" variant="secondary" :href="`tel:${order.phone}`" :label="`Appeler ${order.name}, ${readablePhone(order.phone)}`"><Phone :size="20" aria-hidden="true" />Appeler</UiButton>
      <UiButton v-if="order.mode === 'pickup' && order.status !== 'ready_for_pickup'" variant="secondary" :pending="act.pending.value" @click="act.run('ready')"><Check :size="20" aria-hidden="true" />Prête</UiButton>
      <UiButton v-if="!order.date_pending" @click="handing = true"><HandHeart :size="20" aria-hidden="true" />Remettre</UiButton>
      <ShopCancelOrder :order-id="order.id" :name="order.name" @changed="emit('changed')" />
    </div>
    <UiNotice v-if="act.message.value && !handing" tone="error">{{ act.message.value }}</UiNotice>
    <UiDialog v-model:open="handing" :title="`Remettre à ${order.name}`" text="Demandez son code. Votre argent se libère tout de suite." sheet>
      <UiButton v-if="order.code_blocked" variant="secondary" block @click="act.run('unblock-code')">Redonner 5 essais</UiButton>
      <UiCodeInput v-else v-model="code" label="Code du client" :length="4" :error="act.field('code') ?? act.message.value" @complete="check" />
      <UiButton variant="secondary" block :pending="act.pending.value" @click="act.run('handover')">Remis sans code</UiButton>
      <p class="text-help text-soft">Sans code, votre argent se libère un jour plus tard.</p>
      <UiButton variant="quiet" block @click="act.run('absent')">Le client est absent</UiButton>
    </UiDialog>
  </UiCard>
</template>
