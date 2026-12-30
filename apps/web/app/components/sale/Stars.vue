<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 13:54
  @ Description: Une note de 1 à 5 en étoiles, dite en mots aux lecteurs d'écran.
-->
<script setup lang="ts">
import { Star } from '@lucide/vue'

defineProps<{ score: number }>()
</script>

<template>
  <span class="inline-flex items-center gap-0.5"><Star v-for="n in 5" :key="n" :size="18" :class="n <= score ? 'fill-current text-action' : 'text-edge'" aria-hidden="true" /><span class="sr-only">{{ score }} sur 5</span></span>
</template>
