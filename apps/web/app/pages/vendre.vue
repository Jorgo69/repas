<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Présente la vente de plats et mène à l'ouverture d'une boutique.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 08:43
-->
<script setup lang="ts">
import { UiButton } from '@repas/ui'
import { CalendarCheck, IdCard, ShieldCheck, Store, Wallet } from '@lucide/vue'

const POINTS = [
  [CalendarCheck, 'Vous décidez', 'Vos plats, vos prix, vos jours. Rien d’obligatoire chaque semaine.'],
  [Wallet, 'Commandes déjà payées', 'Le client paie avant. Vous cuisinez la quantité exacte.'],
  [ShieldCheck, 'Votre vie privée', 'Vos clients ne voient jamais votre nom, votre numéro ni votre position exacte.'],
] as const
useSeoMeta({ description: 'Ouvrez votre boutique de plats en quelques minutes. Vos clients commandent et paient avant, vous cuisinez.' })
</script>

<template>
  <PageTitle title="Vendez vos plats" text="Vos clients commandent, vous cuisinez." />
  <ul class="grid gap-5"><li v-for="[icon, title, text] in POINTS" :key="title" class="flex gap-3.5"><span class="grid size-12 shrink-0 place-items-center rounded-control bg-block text-link"><component :is="icon" :size="26" aria-hidden="true" /></span><div><b>{{ title }}</b><p>{{ text }}</p></div></li></ul>
  <UiButton href="/ma-boutique/ouvrir" block><Store :size="20" aria-hidden="true" />Ouvrir ma boutique</UiButton>
  <IconLine :icon="IdCard" class="text-soft">Gratuit. Il faut une pièce d’identité et un numéro Mobile Money.</IconLine>
</template>
