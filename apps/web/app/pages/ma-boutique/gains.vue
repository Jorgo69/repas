<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:37
  @ Description: « Mes gains » : ce qui est à elle, la demande d'argent, et les envois avec leur preuve.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopWithdrawalsCancel, useAction, useMyShopEarningsShow } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiEmpty, UiNotice, UiPill, money, showToast } from '@repas/ui'
import { FileText, HandCoins, History, Hourglass, Send, Smartphone, Wallet, X } from '@lucide/vue'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data: earnings, isPending, error, refetch } = useMyShopEarningsShow()
const asking = ref(false)
const open = computed(() => earnings.value?.withdrawals.find((one) => ['requested', 'taken'].includes(one.status)))
/** Pourquoi elle ne peut pas encore demander ; null = elle peut. */
const wait = computed(() => {
  const now = earnings.value
  if (!now || open.value) return null
  if (!now.account) return 'Ajoutez votre numéro de retrait pour recevoir votre argent.'
  if (!now.account.is_usable) return `Votre nouveau numéro sera utilisable ${sayMoment(now.account.usable_from)}. C’est pour vous protéger.`
  return now.available < now.min_amount ? `Vous pourrez demander votre argent à partir de ${money(now.min_amount)}.` : null
})

const cancel = useAction(async (id: string) => {
  await myShopWithdrawalsCancel(id)
  await refetch()
  showToast({ text: 'Demande annulée. La somme est de nouveau disponible.' })
})

/** Recharge avant de fermer : le solde affiché est toujours le bon. */
async function asked(): Promise<void> {
  await refetch()
  asking.value = false
  showToast({ text: 'Demande envoyée.' })
}
</script>

<template>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <template v-if="earnings">
      <PageTitle title="Mes gains" />
      <!-- L'argent à gauche, ce qui a déjà été demandé à droite -->
      <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 xl:grid-cols-[24rem_minmax(0,1fr)] xl:gap-6">
        <div class="grid gap-4">
          <UiCard class="grid gap-3 lg:p-5">
            <div><p class="flex items-center gap-2 text-soft"><Wallet :size="20" class="text-link" aria-hidden="true" />Disponible</p><p class="text-[2rem] leading-tight font-bold tabular-nums">{{ money(earnings.available) }}</p></div>
            <UiNotice v-if="earnings.available < 0" tone="wait">Un remboursement a dépassé vos gains. Vos prochaines ventes le couvrent, vous n’avez rien à envoyer.</UiNotice>
            <UiButton v-if="!wait && !open" block @click="asking = true"><HandCoins :size="20" aria-hidden="true" />Demander mon argent</UiButton>
            <p v-if="wait">{{ wait }}</p>
            <UiButton v-if="!earnings.account" href="/ma-boutique/verification" block><Smartphone :size="20" aria-hidden="true" />Ajouter mon numéro</UiButton>
          </UiCard>
          <UiCard v-if="earnings.pending" class="grid gap-1 lg:p-5"><p class="flex justify-between gap-3"><span class="flex items-center gap-2 font-bold"><Hourglass :size="20" class="text-link" aria-hidden="true" /><b>En attente</b></span><b class="tabular-nums">{{ money(earnings.pending) }}</b></p><p class="text-help text-soft">Disponible dès que vos clients ont reçu leur plat.</p></UiCard>
          <UiCard v-if="open" class="grid gap-2 lg:p-5">
            <p class="flex items-start justify-between gap-3"><b>Vous recevrez {{ money(open.net_amount) }}</b><UiPill :state="open.status === 'taken' ? 'taken' : 'requested'" /></p>
            <p class="text-soft">{{ open.status === 'taken' ? 'Notre équipe prépare l’envoi.' : `Demandé ${sayMoment(open.requested_at)}. Envoi sous ${earnings.hours} h.` }}</p>
            <UiNotice v-if="cancel.message.value" tone="error">{{ cancel.message.value }}</UiNotice>
            <UiButton v-if="open.status === 'requested'" variant="secondary" :pending="cancel.pending.value" @click="cancel.run(open.id)"><X :size="20" aria-hidden="true" />Annuler la demande</UiButton>
          </UiCard>
        </div>
        <section class="grid gap-3">
          <IconTitle :icon="History">Mes demandes</IconTitle>
          <UiEmpty v-if="!earnings.withdrawals.some((one) => one.id !== open?.id)" title="Rien pour le moment" :icon="Send" />
          <ul v-else class="grid gap-3">
            <li v-for="one in earnings.withdrawals.filter((row) => row.id !== open?.id)" :key="one.id">
              <UiCard class="grid gap-1">
                <p class="flex items-start justify-between gap-3"><b class="tabular-nums">{{ money(one.net_amount) }}</b><UiPill v-if="one.status === 'sent'" state="sent" /><UiPill v-else tone="neutral">{{ one.status === 'failed' ? 'Pas envoyé' : 'Annulé' }}</UiPill></p>
                <p class="text-help text-soft">{{ sayMoment(one.sent_at ?? one.requested_at) }}<template v-if="one.sent_reference">, référence {{ one.sent_reference }}</template></p>
                <p v-if="one.failure_reason">{{ one.failure_reason }} La somme est revenue dans « Disponible ».</p>
                <a v-if="one.proof_url" :href="one.proof_url" target="_blank" rel="noopener" class="flex min-h-12 w-fit items-center gap-2 font-semibold text-link"><FileText :size="20" aria-hidden="true" />Voir la preuve</a>
              </UiCard>
            </li>
          </ul>
        </section>
      </div>
      <UiDialog v-model:open="asking" title="Demander mon argent" sheet><ShopWithdrawalForm v-if="earnings.account" :available="earnings.available" :min="earnings.min_amount" :fee="earnings.fee_amount" :account="earnings.account" :hours="earnings.hours" @done="asked" /></UiDialog>
    </template>
  </QueryState>
</template>
