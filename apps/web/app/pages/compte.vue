<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Compte de la personne : son contact, sa boutique, se déconnecter.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { sessionsDestroy, useAction, useMeShow } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, readablePhone } from '@repas/ui'
import { CircleUser, LogOut, ReceiptText, ShieldCheck, Store } from '@lucide/vue'

definePageMeta({ middleware: 'connecte' })
const { data: me, isPending, error, refetch } = useMeShow()
const { $queryClient } = useNuxtApp()

const leave = useAction(async () => {
  await sessionsDestroy()
  $queryClient.clear()
  forgetKept()
  await navigateTo('/')
})
</script>

<template>
  <PageTitle title="Mon compte" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiCard class="grid gap-1.5"><IconLine :icon="CircleUser"><b>{{ me?.phone ? readablePhone(me.phone) : me?.email }}</b></IconLine><IconLine :icon="ShieldCheck" class="text-soft">Jamais montré au public.</IconLine></UiCard>
    <EntryCard href="/mes-commandes" :icon="ReceiptText" title="Mes commandes" text="Suivre et retrouver" />
    <EntryCard href="/ma-boutique" :icon="Store" title="Ma boutique" text="Vendre vos plats" />
    <UiNotice v-if="leave.message.value" tone="error">{{ leave.message.value }}</UiNotice>
    <UiButton variant="secondary" :pending="leave.pending.value" @click="leave.run()"><LogOut :size="20" aria-hidden="true" />Se déconnecter</UiButton>
  </QueryState>
</template>
