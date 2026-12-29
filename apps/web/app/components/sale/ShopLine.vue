<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Nom de la boutique sous un plat ou une vente, avec sa ville.
-->
<script setup lang="ts">
defineProps<{ shop: { name: string; slug: string; city: string } }>()
</script>

<template>
  <p><NuxtLink :to="`/boutique/${shop.slug}`" class="inline-flex min-h-12 items-center font-semibold text-link">{{ shop.name }}</NuxtLink><span class="text-soft">, {{ shop.city }}</span></p>
</template>
