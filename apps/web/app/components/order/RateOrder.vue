<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Donner son avis, jamais obligatoire.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 00:30
-->
<script setup lang="ts">
import { trackingRatingStore, useAction } from '@repas/contracts'
import { UiButton, UiCard, UiInput, UiNotice, showToast } from '@repas/ui'
import { Star } from '@lucide/vue'

const props = defineProps<{ token: string; shop: string; refresh: () => Promise<unknown> }>()
const score = ref(0)
const comment = ref('')
const WORDS = ['', 'Mauvais', 'Pas terrible', 'Correct', 'Bon', 'Excellent']
const send = useAction(async () => {
  await trackingRatingStore(props.token, { score: score.value, comment: comment.value.trim() || undefined })
  await props.refresh()
  showToast({ text: 'Merci pour votre avis' })
})
</script>

<template>
  <UiCard>
    <form class="grid gap-3" @submit.prevent="send.run()">
      <fieldset>
        <legend class="font-bold">{{ shop }} : c’était comment ?</legend>
        <div class="flex items-center">
          <label v-for="n in 5" :key="n" class="grid size-12 cursor-pointer place-items-center rounded-control has-focus-visible:outline-3 has-focus-visible:outline-action"><input v-model="score" type="radio" name="note" :value="n" class="sr-only" /><Star :size="28" :class="n <= score ? 'fill-current text-action' : 'text-soft'" aria-hidden="true" /><span class="sr-only">{{ n }} sur 5, {{ WORDS[n] }}</span></label>
          <span class="ml-2 font-semibold" aria-hidden="true">{{ WORDS[score] }}</span>
        </div>
      </fieldset>
      <template v-if="score">
        <UiInput v-model="comment" label="Un mot pour les autres" optional multiline :maxlength="500" :error="send.field('comment')" />
        <UiNotice v-if="send.message.value && !send.field('comment')" tone="error">{{ send.message.value }}</UiNotice>
        <UiButton type="submit" block :pending="send.pending.value">Publier mon avis</UiButton>
      </template>
    </form>
  </UiCard>
</template>
