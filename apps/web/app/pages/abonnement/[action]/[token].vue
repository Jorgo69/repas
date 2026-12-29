<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 00:21
  @ Description: Arrivée depuis un email : confirmer ou arrêter de suivre une boutique, sans autre geste.
-->
<script setup lang="ts">
import { followsConfirm, followsStop, useAction } from '@repas/contracts'
import { UiButton, UiNotice } from '@repas/ui'

definePageMeta({ validate: (route) => ['confirmer', 'arreter'].includes(String(route.params.action)) })
const { action, token } = useRoute().params as { action: string; token: string }
const stopping = action === 'arreter'
useSeoMeta({ title: stopping ? 'Ne plus suivre' : 'Suivre une vendeuse', robots: 'noindex, nofollow', referrer: 'no-referrer' })
const shop = ref<{ name: string; slug: string } | null>(null)
const act = useAction(async () => { shop.value = await (stopping ? followsStop : followsConfirm)({ token }) })
// Dans le navigateur seulement : une messagerie qui visite le lien d'avance ne décide pas à sa place
onMounted(() => act.run())
</script>

<template>
  <h1 class="text-title font-bold">{{ stopping ? 'Ne plus suivre' : 'Suivre une vendeuse' }}</h1>
  <div role="status" class="grid gap-4">
    <template v-if="shop"><UiNotice tone="ok">{{ stopping ? `C’est fait. Plus d’email pour ${shop.name}.` : `C’est fait. Vous recevrez un email à chaque vente de ${shop.name}.` }}</UiNotice><UiButton :href="`/boutique/${shop.slug}`" :variant="stopping ? 'secondary' : 'primary'" block>{{ stopping ? 'Voir la boutique' : 'Voir ses plats' }}</UiButton></template>
    <p v-else-if="act.pending.value || !act.error.value" class="text-soft">Un instant…</p>
    <template v-else><UiNotice tone="error">{{ stopping ? act.message.value : 'Ce lien ne marche plus. Demandez à suivre de nouveau, sur la page de la boutique.' }}</UiNotice><UiButton variant="secondary" block @click="act.run()">Réessayer</UiButton></template>
  </div>
</template>
