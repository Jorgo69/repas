<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: « Prévenez-moi » sur un plat épuisé.
-->
<script setup lang="ts">
import { saleDishesWaitingList } from '@repas/contracts'

defineProps<{ dish: { id: string; name: string } }>()
</script>

<template>
  <SaleEmailDialog :title="dish.name" text="Si une portion se libère, vous recevez un email. Le premier qui paie l’obtient." button="Prévenez-moi" :label="`Prévenez-moi pour ${dish.name}`" action="Prévenez-moi" done="C’est noté. Gardez un œil sur vos emails." :submit="(email: string) => saleDishesWaitingList(dish.id, { email })" />
</template>
