<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Nom de la boutique sous un plat ou une vente, avec sa ville.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 09:49
-->
<script setup lang="ts">
import { MapPin, Store } from '@lucide/vue'

defineProps<{ shop: { name: string; slug: string; city: string } }>()
</script>

<template>
  <div class="flex flex-wrap items-center gap-x-4"><h1 class="text-title font-bold"><NuxtLink :to="`/boutique/${shop.slug}`" class="inline-flex min-h-12 items-center gap-2 text-link"><Store :size="26" class="shrink-0" aria-hidden="true" />{{ shop.name }}</NuxtLink></h1><span class="inline-flex items-center gap-1.5 text-soft"><MapPin :size="18" aria-hidden="true" />{{ shop.city }}</span></div>
</template>
