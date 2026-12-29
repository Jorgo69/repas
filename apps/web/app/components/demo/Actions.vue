<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Planche : couleurs et boutons.
-->
<script setup lang="ts">
import { ArrowLeft, Phone, Share2 } from '@lucide/vue'
import { UiButton } from '@repas/ui'

const colors = [['bg-action', 'Bissap, action'], ['bg-maize', 'Maïs, livraison'], ['bg-ink', 'Encre, texte'], ['bg-block', 'Bloc'], ['bg-ok', 'Réussite'], ['bg-error', 'Erreur']]
/** Imite un appel à l'API d'une seconde et demie. */
const wait = () => new Promise((resolve) => setTimeout(resolve, 1500))
</script>

<template>
  <DemoGroup title="Couleurs">
    <div v-for="[color, name] in colors" :key="name"><div class="h-16 rounded-control border border-line" :class="color" /><p class="text-help text-soft">{{ name }}</p></div>
  </DemoGroup>
  <DemoGroup title="Boutons">
    <div class="flex flex-wrap gap-3"><UiButton>Principal</UiButton><UiButton variant="secondary">Secondaire</UiButton><UiButton variant="quiet">Discret</UiButton><UiButton variant="danger">Danger</UiButton><UiButton variant="share"><Share2 :size="20" />WhatsApp</UiButton></div>
    <div class="flex flex-wrap gap-3"><UiButton disabled>Désactivé</UiButton><UiButton pending>Envoi</UiButton><UiButton variant="secondary" icon label="Retour"><ArrowLeft :size="20" /></UiButton><UiButton variant="secondary" icon label="Appeler"><Phone :size="20" /></UiButton></div>
    <div class="grid gap-1.5"><UiButton block :action="wait">Payer 4 590 F</UiButton><p class="text-help text-soft">Un seul appui possible : le bouton attend la réponse.</p></div>
  </DemoGroup>
</template>
