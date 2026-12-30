<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Titre d'une partie de page, avec son icône pour la retrouver d'un coup d'œil.
-->
<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ icon: Component }>()
</script>

<template>
  <h2 class="flex items-center gap-2 text-sub font-bold"><component :is="icon" :size="22" class="shrink-0 text-link" aria-hidden="true" /><slot /></h2>
</template>
