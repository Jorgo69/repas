<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Une entrée du compte : icône, titre, explication, et la flèche qui dit que ça s'ouvre.
-->
<script setup lang="ts">
import { UiCard } from '@repas/ui'
import { ChevronRight } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{ href: string; icon: Component; title: string; text: string }>()
</script>

<template>
  <UiCard :href class="hover:bg-block">
    <span class="flex items-center gap-3.5"><component :is="icon" :size="26" class="shrink-0 text-link" aria-hidden="true" /><span class="grow"><b class="block">{{ title }}</b><span class="text-help text-soft">{{ text }}</span></span><ChevronRight :size="22" class="shrink-0 text-soft" aria-hidden="true" /></span>
  </UiCard>
</template>
