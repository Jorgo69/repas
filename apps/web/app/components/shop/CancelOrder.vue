<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: La vendeuse annule une commande : le client est remboursé en entier.
-->
<script setup lang="ts">
import { myShopOrdersCancel, useAction } from '@repas/contracts'
import { UiButton, UiDialog, UiInput } from '@repas/ui'

const props = defineProps<{ orderId: string; name: string }>()
const emit = defineEmits<{ changed: [] }>()
const open = ref(false)
const reason = ref('')
const cancel = useAction(async () => { await myShopOrdersCancel(props.orderId, { reason: reason.value }); open.value = false; emit('changed') })
</script>

<template>
  <UiDialog v-model:open="open" :title="`Annuler la commande de ${name} ?`" text="Nous lui rendons tout. Les frais de son paiement sont pour vous.">
    <template #trigger><UiButton variant="quiet" :label="`Annuler la commande de ${name}`">Annuler</UiButton></template>
    <UiInput v-model="reason" label="Raison, lue par votre client" multiline :maxlength="200" :error="cancel.field('reason') ?? cancel.message.value" />
    <UiButton variant="danger" block :pending="cancel.pending.value" :disabled="reason.trim().length < 3" @click="cancel.run()">Annuler la commande</UiButton>
  </UiDialog>
</template>
