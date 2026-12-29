<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Numéro Mobile Money qui recevra les gains, avec son titulaire.
-->
<script setup lang="ts">
import { myShopPayoutAccountsStore, useAction, type Network } from '@repas/contracts'
import { UiButton, UiInput, UiNotice, UiPhoneInput, UiSegmented } from '@repas/ui'

const emit = defineEmits<{ done: [] }>()
const NETWORKS: { value: Network; label: string }[] = [{ value: 'mtn', label: 'MTN' }, { value: 'moov', label: 'Moov' }, { value: 'celtiis', label: 'Celtiis' }]
const form = reactive({ network: 'mtn' as Network, phone: '', holder_name: '' })

const save = useAction(async () => {
  await myShopPayoutAccountsStore({ ...form })
  emit('done')
})
</script>

<template>
  <form class="grid gap-4" @submit.prevent="save.run()">
    <UiSegmented v-model="form.network" label="Réseau" :options="NETWORKS" />
    <UiPhoneInput v-model="form.phone" label="Numéro Mobile Money" :error="save.field('phone')" />
    <UiInput v-model="form.holder_name" label="Nom du titulaire" help="Celui qui s’affiche quand on vous envoie de l’argent." :maxlength="80" :error="save.field('holder_name')" />
    <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="save.pending.value" :disabled="!form.phone || !form.holder_name">Enregistrer ce numéro</UiButton>
  </form>
</template>
