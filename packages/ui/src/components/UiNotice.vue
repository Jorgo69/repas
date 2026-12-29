<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Message dans la page : information, réussite, attente ou erreur.
-->
<script setup lang="ts">
import { Check, CircleAlert, Clock, X } from '@lucide/vue'

withDefaults(defineProps<{ tone?: 'info' | 'ok' | 'wait' | 'error' }>(), { tone: 'info' })
const icons = { info: CircleAlert, ok: Check, wait: Clock, error: X }
const tones = { info: 'bg-block', ok: 'bg-ok-block', wait: 'bg-wait-block', error: 'bg-error-block' }
</script>

<template>
  <div class="flex gap-2.5 rounded-control px-3.5 py-3" :class="tones[tone]" :role="tone === 'error' ? 'alert' : 'status'">
    <component :is="icons[tone]" :size="20" class="mt-0.5 shrink-0" aria-hidden="true" />
    <div class="grow"><slot /></div>
  </div>
</template>
