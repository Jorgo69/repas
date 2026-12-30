<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Étape 2 sur 3 : la pièce et le numéro de retrait. Sert aussi à corriger ce que l'équipe a demandé.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { UiButton, UiCard, UiNotice, UiSteps } from '@repas/ui'
import { Check, IdCard, Smartphone } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: shop, isPending, error, refetch, reload } = useShop()
const editing = ref<'identity' | 'payout' | null>(null)
const showIdentity = computed(() => editing.value === 'identity' || shop.value?.has_identity === false)
const showPayout = computed(() => editing.value === 'payout' || (shop.value?.has_identity === true && !shop.value.payout_accounts.length))

/** Après chaque envoi : la suite, ou l'accueil quand tout est parti. */
async function done(): Promise<void> {
  const fixing = editing.value !== null
  editing.value = null
  await reload()
  if (shop.value && !needsPapers(shop.value)) await navigateTo(fixing ? '/ma-boutique' : '/ma-boutique/plats/nouveau')
}
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="shop">
      <UiSteps v-if="shop.status === 'incomplete'" :current="2" :total="3" />
      <PageTitle title="Votre identité et vos gains" :back="shop.status === 'incomplete' ? undefined : '/ma-boutique/fiche'" text="Seule notre équipe voit votre pièce. Vos clients, jamais." />
      <UiNotice v-if="shop.status === 'to_fix'" tone="error">{{ shop.status_reason }}</UiNotice>
      <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 xl:grid-cols-2">
        <section class="grid gap-3">
          <IconTitle :icon="IdCard">Pièce d’identité</IconTitle>
          <ShopIdentityForm v-if="showIdentity" @done="done" />
          <UiCard v-else class="flex items-center justify-between gap-3"><span class="flex items-center gap-2"><Check :size="20" class="text-ok" aria-hidden="true" />Pièce reçue</span><UiButton v-if="shop.status !== 'approved'" variant="quiet" label="Changer la pièce" @click="editing = 'identity'">Changer</UiButton></UiCard>
        </section>
        <section class="grid gap-3">
          <IconTitle :icon="Smartphone">Où envoyer vos gains</IconTitle>
          <ShopPayoutForm v-if="showPayout" @done="done" />
          <UiCard v-else-if="shop.payout_accounts[0]" class="flex items-center justify-between gap-3"><span><b>•• {{ shop.payout_accounts[0].last4 }}</b><br /><span class="text-help text-soft">{{ shop.payout_accounts[0].holder_name }}</span></span><UiButton variant="quiet" label="Changer le numéro" @click="editing = 'payout'">Changer</UiButton></UiCard>
          <p v-else class="text-soft">Juste après la pièce.</p>
        </section>
      </div>
    </template>
  </QueryState>
</template>
