<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 10:09
  @ Description: Un avis public : étoiles, prénom, texte et réponse de la vendeuse.
-->
<script setup lang="ts">
import { UiCard } from '@repas/ui'
import { MessageCircle, Star } from '@lucide/vue'

defineProps<{ review: { id: string; score: number; name: string; comment: string | null; reply: string | null } }>()
</script>

<template>
  <UiCard class="h-full">
    <div class="flex h-full flex-col items-start gap-1.5">
      <p class="flex items-center gap-0.5"><Star v-for="n in 5" :key="n" :size="18" :class="n <= review.score ? 'fill-current text-action' : 'text-edge'" aria-hidden="true" /><span class="sr-only">{{ review.score }} sur 5, </span><b class="ml-2">{{ review.name }}</b></p>
      <p v-if="review.comment">{{ review.comment }}</p>
      <IconLine v-if="review.reply" :icon="MessageCircle" class="text-soft">Réponse : {{ review.reply }}</IconLine>
      <div class="mt-auto"><ReportDialog :id="review.id" type="rating" :name="`l’avis de ${review.name}`" /></div>
    </div>
  </UiCard>
</template>
