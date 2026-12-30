<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Prix de livraison : les nôtres ou les siens, et jusqu'où elle livre.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
import { myShopDeliveryPricesDestroy, myShopDeliveryPricesUpdate, myShopUpdate, useAction, useMyShopDeliveryPricesShow, useMyShopLandmarkRequestsIndex } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiMoneyInput, UiNotice, UiPill, UiSegmented, money, showToast } from '@repas/ui'
import { MapPin, Plus, Store, Trash2, Wallet } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data, isPending, error, refetch } = useMyShopDeliveryPricesShow()
const { reload } = useShop()
const { data: proposed, refetch: readProposed } = useMyShopLandmarkRequestsIndex()
const ANSWERS = { open: { tone: 'wait', label: 'En attente' }, added: { tone: 'ok', label: 'Ajouté' }, refused: { tone: 'neutral', label: 'Non retenu' } } as const
const source = ref<'platform' | 'own'>('platform')
const limit = ref('')
const tiers = ref<{ km: string; price: number | null }[]>([])

/** Mètres vers kilomètres, avec une virgule. */
const km = (meters: number): string => (meters / 1000).toLocaleString('fr-FR')
/** Kilomètres tapés vers mètres ; rien si ce n'est pas un nombre. */
const meters = (text: string): number => Math.round(Number(text.replace(',', '.')) * 1000)

watch(data, (value) => {
  if (!value) return
  source.value = value.source
  limit.value = value.max_delivery_distance_m ? km(value.max_delivery_distance_m) : ''
  // Ses prix partent des nôtres : elle change seulement ce qui la gêne
  tiers.value = (value.own.length ? value.own : value.models).map((tier) => ({ km: km(tier.max_distance_m), price: tier.price }))
}, { immediate: true })

const save = useAction(async () => {
  if (source.value === 'own') await myShopDeliveryPricesUpdate({ tiers: tiers.value.map((tier) => ({ max_distance_m: meters(tier.km), price: tier.price ?? 0 })) })
  else await myShopDeliveryPricesDestroy()
  await myShopUpdate({ max_delivery_distance_m: limit.value.trim() ? meters(limit.value) : null })
  await Promise.all([refetch(), reload()])
  showToast({ text: 'Livraison enregistrée' })
})
</script>

<template>
  <PageTitle title="Livraison" back="/ma-boutique/fiche" text="Le client paie la livraison avec sa commande, selon la distance." />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <form class="grid max-w-2xl gap-5" @submit.prevent="save.run()">
      <UiSegmented v-model="source" label="Prix utilisés" :options="[{ value: 'platform', label: 'Nos modèles', icon: Store }, { value: 'own', label: 'Mes prix', icon: Wallet }]" />
      <UiCard v-if="source === 'platform'" flush>
        <dl><div v-for="tier in data?.models" :key="tier.max_distance_m" class="flex min-h-12 items-center justify-between border-b border-line px-3.5 last:border-0"><dt>Jusqu’à {{ km(tier.max_distance_m) }} km</dt><dd class="font-bold tabular-nums">{{ money(tier.price) }}</dd></div></dl>
      </UiCard>
      <fieldset v-else class="grid gap-4">
        <legend class="sr-only">Mes prix</legend>
        <div v-for="(tier, i) in tiers" :key="i" class="grid grid-cols-[1fr_1fr_auto] items-end gap-2">
          <UiInput v-model="tier.km" :label="`Jusqu’à, ligne ${i + 1}`" inputmode="decimal" only="decimal" :error="save.field(`tiers.${i}.max_distance_m`)"><template #after>km</template></UiInput>
          <UiMoneyInput v-model="tier.price" :label="`Prix, ligne ${i + 1}`" :error="save.field(`tiers.${i}.price`)" />
          <UiButton variant="quiet" icon :label="`Enlever la ligne ${i + 1}`" :disabled="tiers.length === 1" @click="tiers.splice(i, 1)"><Trash2 :size="20" aria-hidden="true" /></UiButton>
        </div>
        <UiButton variant="secondary" :disabled="tiers.length >= 12" @click="tiers.push({ km: '', price: null })"><Plus :size="20" aria-hidden="true" />Ajouter une distance</UiButton>
      </fieldset>
      <UiInput v-model="limit" label="Je livre jusqu’à" inputmode="decimal" only="decimal" optional help="Vide : aussi loin que les prix ci-dessus." :error="save.field('max_delivery_distance_m')"><template #after>km</template></UiInput>
      <UiNotice v-if="save.message.value" tone="error">{{ save.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="save.pending.value">Enregistrer</UiButton>
    </form>
    <UiCard class="grid max-w-2xl gap-4">
      <IconTitle :icon="MapPin">Repères connus</IconTitle>
      <p>Sans GPS, votre client choisit un repère près de chez lui. Il sert à calculer la distance. Un lieu connu manque ? Proposez-le.</p>
      <ul v-if="proposed?.data.length" aria-label="Mes repères proposés"><li v-for="one in proposed.data" :key="one.id" class="flex min-h-12 items-center justify-between gap-3 border-b border-line last:border-0"><span>{{ one.name }}</span><UiPill :tone="ANSWERS[one.status].tone">{{ ANSWERS[one.status].label }}</UiPill></li></ul>
      <PlaceProposeLandmark @sent="readProposed()" />
    </UiCard>
  </QueryState>
</template>
