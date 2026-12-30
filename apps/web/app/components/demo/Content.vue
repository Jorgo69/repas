<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Planche : cartes, états et messages.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 07:57
-->
<script setup lang="ts">
import { ShoppingBag } from '@lucide/vue'
import { STATES, UiButton, UiCard, UiDayPicker, UiDishCard, UiDishRow, UiEmpty, UiNotice, UiPill, UiSkeleton, type StateName } from '@repas/ui'

const day = ref('2027-01-09')
const states = Object.keys(STATES) as StateName[]
</script>

<template>
  <DemoGroup title="Choisir un jour, voir un plat">
    <UiDayPicker v-model="day" label="Jour de livraison" :days="['2027-01-09', '2027-01-10'].map(dayChoice)" />
    <UiDishCard name="Atassi" :price="1500" details="Chez Afi, à 3 km" note="Commandez avant jeudi 18 h" :left="8" href="#" sizes="320px" />
  </DemoGroup>
  <DemoGroup title="Cartes">
    <div class="grid gap-2.5"><UiDishRow name="Atassi" :price="1500" details="Chez Afi, à environ 3 km" :left="8" /><UiDishRow name="Atassi" :price="1500" details="Chez Rose, à environ 5 km" :left="0" /></div>
    <UiCard class="grid gap-2"><p class="flex justify-between font-bold">Koffi <UiPill state="paid" /></p><p>2 Atassi, poisson frit, sans piment</p><p class="flex justify-between"><span class="text-help text-soft">Samedi, livraison</span><b class="tabular-nums">4 000 F</b></p></UiCard>
    <UiCard class="grid gap-2"><p class="text-help text-soft">Disponible</p><p class="text-title font-bold tabular-nums">57 400 F</p><UiButton>Demander mon argent</UiButton></UiCard>
  </DemoGroup>
  <DemoGroup title="États et messages">
    <div class="flex flex-wrap gap-2.5"><UiPill v-for="state in states" :key="state" :state /></div>
    <div class="grid gap-2.5"><UiNotice>Votre vente ouvre demain, lundi.</UiNotice><UiNotice tone="ok">Votre argent est envoyé.</UiNotice><UiNotice tone="wait">Pas de réseau. Liste de 11 h 42.</UiNotice><UiNotice tone="error">Il ne reste que 1 Atassi.</UiNotice></div>
    <UiEmpty title="Pas encore de commande" text="Partagez votre vente pour recevoir la première." :icon="ShoppingBag"><UiButton variant="share">Partager</UiButton></UiEmpty>
    <UiSkeleton :lines="2" />
  </DemoGroup>
</template>
