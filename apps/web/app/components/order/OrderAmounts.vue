<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:08
  @ Description: Détail du total : plats, livraison, frais de paiement.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 11:26
-->
<script setup lang="ts">
import { money } from '@repas/ui'

defineProps<{ dishes: number; delivery: number | null; paymentFee: number; /** Livraison demandée, lieu pas encore connu : on ne laisse pas croire que le total est complet */ awaitsPlace?: boolean }>()
</script>

<template>
  <dl class="grid grid-cols-[1fr_auto] gap-y-1.5 tabular-nums">
    <dt>Plats</dt><dd class="pl-4 text-right">{{ money(dishes) }}</dd>
    <template v-if="delivery !== null"><dt>Livraison</dt><dd class="pl-4 text-right">{{ money(delivery) }}</dd></template>
    <template v-else-if="awaitsPlace"><dt>Livraison</dt><dd class="pl-4 text-right text-soft">selon le lieu</dd></template>
    <dt>Frais de paiement</dt><dd class="pl-4 text-right">{{ money(paymentFee) }}</dd>
    <dt class="border-t border-line pt-2 text-sub font-bold">{{ awaitsPlace ? 'Total sans livraison' : 'Total' }}</dt><dd class="border-t border-line pt-2 text-right text-sub font-bold">{{ money(dishes + (delivery ?? 0) + paymentFee) }}</dd>
  </dl>
</template>
