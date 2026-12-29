<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:01
  @ Description: Ses avis : elle répond une fois, elle ne supprime pas.
-->
<script setup lang="ts">
import { myShopRatingsReply, useAction, useMyShopRatingsIndex } from '@repas/contracts'
import { UiButton, UiCard, UiDialog, UiEmpty, UiInput } from '@repas/ui'

definePageMeta({ middleware: 'connecte', layout: 'seller' })
const { data, isPending, error, refetch } = useMyShopRatingsIndex()
const replying = ref<{ id: string; name: string } | null>(null)
const text = ref('')
const reply = useAction(async () => {
  await myShopRatingsReply(replying.value!.id, { reply: text.value })
  await refetch()
  replying.value = null
  text.value = ''
})
</script>

<template>
  <PageTitle title="Avis" back="/ma-boutique/fiche" :text="data?.average ? `${data.average.toLocaleString('fr-FR')} sur 5, ${data.count} avis` : undefined" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.data.length" title="Pas encore d’avis" text="Vos clients peuvent en laisser un après la remise." />
    <UiCard v-for="one in data?.data" :key="one.id" class="grid gap-1"><p><b>{{ one.score }} sur 5</b>, {{ one.name }}</p><p v-if="one.comment">{{ one.comment }}</p><p v-if="one.reply" class="text-soft">Votre réponse : {{ one.reply }}</p><UiButton v-else variant="quiet" class="w-fit" :label="`Répondre à ${one.name}`" @click="replying = one">Répondre</UiButton></UiCard>
    <UiDialog :open="Boolean(replying)" :title="`Répondre à ${replying?.name}`" text="Tout le monde peut lire votre réponse." sheet @update:open="replying = null">
      <form class="grid gap-4" @submit.prevent="reply.run()"><UiInput v-model="text" label="Votre réponse" multiline :maxlength="500" :error="reply.field('reply') ?? reply.message.value" /><UiButton type="submit" block :pending="reply.pending.value" :disabled="text.trim().length < 2">Publier</UiButton></form>
    </UiDialog>
  </QueryState>
</template>
