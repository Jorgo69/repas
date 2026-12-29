<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Écran vide ou en erreur : une phrase, une explication et une action.
-->
<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ title: string; text?: string; icon?: Component }>()
</script>

<template>
  <div class="grid justify-items-center gap-2.5 rounded-card bg-block px-3.5 py-6 text-center">
    <component :is="icon" v-if="icon" :size="36" aria-hidden="true" />
    <p class="font-semibold">{{ title }}</p>
    <p v-if="text" class="text-help text-soft">{{ text }}</p>
    <slot />
  </div>
</template>
