<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 09:36
  @ Description: Panier fixe à côté des plats, sur ordinateur : on voit ce qu'on a pris et le total sans quitter la page.
-->
<script setup lang="ts">
import { UiButton, money } from '@repas/ui'
import { ArrowRight, ShoppingBasket } from '@lucide/vue'

const props = defineProps<{ slug: string }>()
const { lines, count, total, setQuantity } = useCart(props.slug)
const { count: all } = useBaskets()
</script>

<template>
  <!-- Longue liste : seuls les plats défilent, le total reste visible -->
  <aside aria-label="Votre panier ici" class="sticky top-24 hidden max-h-[calc(100dvh-7.5rem)] flex-col rounded-card border border-line bg-page lg:flex">
    <div class="p-4 pb-3"><IconTitle :icon="ShoppingBasket">Votre panier</IconTitle></div>
    <p v-if="!lines.length" class="px-4 pb-5 text-soft">Rien pour le moment. Choisissez un plat, il s’affiche ici.</p>
    <template v-else>
      <ul class="grid gap-4 overflow-y-auto border-t border-line p-4"><li v-for="line in lines" :key="line.index"><CartLine :line compact @change="setQuantity(line.index, $event)" /></li></ul>
      <div class="grid gap-2 border-t border-line p-4">
        <p class="flex justify-between gap-3 text-sub font-bold"><span>Plats</span><span class="tabular-nums">{{ money(total) }}</span></p>
        <p class="text-help text-soft">Livraison et frais de paiement à l’étape suivante.</p>
        <UiButton :href="`/vente/${slug}/commander`" block>Commander, {{ money(total) }}<ArrowRight :size="20" aria-hidden="true" /></UiButton>
      </div>
    </template>
    <NuxtLink v-if="all > count" to="/panier" class="mx-4 mb-3 flex min-h-12 items-center font-semibold text-link">Voir aussi vos autres vendeuses</NuxtLink>
  </aside>
</template>
