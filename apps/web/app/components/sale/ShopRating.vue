<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Note d'une boutique, quand elle a au moins un avis.
-->
<script setup lang="ts">
import { Star } from '@lucide/vue'

defineProps<{ rating: { average: number; count: number } | null }>()
</script>

<template>
  <p v-if="rating" class="flex items-center gap-1 text-help"><Star :size="16" class="fill-current text-action" aria-hidden="true" /><b>{{ rating.average.toLocaleString('fr-FR') }}</b><span class="sr-only">sur 5</span><span class="text-soft">{{ rating.count }} avis</span></p>
</template>
