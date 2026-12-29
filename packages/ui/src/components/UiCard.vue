<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Bloc encadré qui regroupe ce qui va ensemble.
-->
<script setup lang="ts">
defineProps<{ href?: string; flush?: boolean }>()
</script>

<template>
  <component :is="href ? 'a' : 'div'" :href class="block overflow-hidden rounded-card border border-line bg-page text-ink no-underline" :class="!flush && 'p-3.5'">
    <slot />
  </component>
</template>
