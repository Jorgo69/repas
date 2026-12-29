<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Présente la vente de plats et mène à l'ouverture d'une boutique.
-->
<script setup lang="ts">
import { UiButton } from '@repas/ui'

const POINTS = [
  ['Vous décidez', 'Vos plats, vos prix, vos jours. Rien d’obligatoire chaque semaine.'],
  ['Commandes déjà payées', 'Le client paie avant. Vous cuisinez la quantité exacte.'],
  ['Votre vie privée', 'Vos clients ne voient jamais votre nom, votre numéro ni votre position exacte.'],
]
useSeoMeta({ description: 'Ouvrez votre boutique de plats en quelques minutes. Vos clients commandent et paient avant, vous cuisinez.' })
</script>

<template>
  <PageTitle title="Vendez vos plats" text="Vos clients commandent, vous cuisinez." />
  <ul class="grid gap-4"><li v-for="[title, text] in POINTS" :key="title"><b>{{ title }}</b><p>{{ text }}</p></li></ul>
  <UiButton href="/ma-boutique/ouvrir" block>Ouvrir ma boutique</UiButton>
  <p class="text-help text-soft">Gratuit. Il faut une pièce d’identité et un numéro Mobile Money.</p>
</template>
