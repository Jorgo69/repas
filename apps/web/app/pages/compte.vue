<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Compte de la personne : son contact, sa boutique, se déconnecter.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 23:28
-->
<script setup lang="ts">
import { sessionsDestroy, useAction, useMeShow } from '@repas/contracts'
import { UiButton, UiCard, UiNotice, readablePhone } from '@repas/ui'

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
    <UiCard><b>{{ me?.phone ? readablePhone(me.phone) : me?.email }}</b><p class="text-help text-soft">Jamais montré au public.</p></UiCard>
    <UiCard href="/mes-commandes"><b>Mes commandes</b><p class="text-help text-soft">Suivre et retrouver</p></UiCard>
    <UiCard href="/ma-boutique"><b>Ma boutique</b><p class="text-help text-soft">Vendre vos plats</p></UiCard>
    <UiNotice v-if="leave.message.value" tone="error">{{ leave.message.value }}</UiNotice>
    <UiButton variant="secondary" :pending="leave.pending.value" @click="leave.run()">Se déconnecter</UiButton>
  </QueryState>
</template>
