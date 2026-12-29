<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Quand rien ne se commande : la vente en cours, sinon la date de la prochaine.
-->
<script setup lang="ts">
import { UiButton, UiNotice } from '@repas/ui'

defineProps<{ next: { slug: string | null; opens_at: string } | null }>()
</script>

<template>
  <UiButton v-if="next?.slug" :href="`/vente/${next.slug}`" block>Voir la vente en cours</UiButton>
  <UiNotice v-else-if="next">Prochaine vente : {{ sayMoment(next.opens_at) }}</UiNotice>
</template>
