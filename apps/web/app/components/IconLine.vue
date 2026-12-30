<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Une information et son icône, sur une ligne.
-->
<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ icon: Component }>()
</script>

<template>
  <p class="flex items-start gap-2"><component :is="icon" :size="20" class="mt-0.5 shrink-0 text-link" aria-hidden="true" /><span class="min-w-0"><slot /></span></p>
</template>
