<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Suivre une vendeuse : un email à chaque nouvelle vente, rien d'autre.
-->
<script setup lang="ts">
import { shopsFollowersStore } from '@repas/contracts'

defineProps<{ shop: { name: string; slug: string } }>()
</script>

<template>
  <SaleEmailDialog :title="`Suivre ${shop.name}`" text="Un email à chaque nouvelle vente. Vous arrêtez quand vous voulez." button="Suivre cette vendeuse" action="Suivre" done="Ouvrez l’email que nous venons d’envoyer, puis touchez le bouton pour confirmer." :submit="(email: string) => shopsFollowersStore(shop.slug, { email })" />
</template>
