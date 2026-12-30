<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Le panier : les plats choisis, rangés par vendeuse. Chacune se paie à part, car chacune a ses jours.
-->
<script setup lang="ts">
import { UiButton, UiCard, UiEmpty } from '@repas/ui'
import { CalendarDays, ShieldCheck, ShoppingBasket, Store } from '@lucide/vue'

useSeoMeta({ title: 'Mon panier', robots: 'noindex' })
definePageMeta({ wide: true })
const { baskets, ready } = useBaskets()
const slugs = computed(() => Object.keys(baskets.value).filter((slug) => baskets.value[slug]!.length))
</script>

<template>
  <PageTitle title="Mon panier" />
  <template v-if="ready">
    <UiEmpty v-if="!slugs.length" title="Votre panier est vide" text="Choisissez un jour, puis un plat." :icon="ShoppingBasket"><UiButton href="/">Voir les plats</UiButton></UiEmpty>
    <div v-else class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
      <div class="grid gap-5"><CartShop v-for="slug in slugs" :key="slug" :slug /></div>
      <UiCard class="grid gap-3 lg:sticky lg:top-24">
        <h2 class="text-sub font-bold">Bon à savoir</h2>
        <IconLine v-if="slugs.length > 1" :icon="Store">Vous avez {{ slugs.length }} vendeuses : chacune se commande et se paie à part.</IconLine>
        <IconLine :icon="CalendarDays">Vous choisissez le jour et le lieu à l’étape suivante.</IconLine>
        <IconLine :icon="ShieldCheck">Vous pouvez annuler jusqu’à l’heure limite. Vous êtes remboursé, sauf les frais de paiement.</IconLine>
      </UiCard>
    </div>
  </template>
</template>
