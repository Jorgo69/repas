<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Pastille d'état : un mot et une icône, jamais une couleur seule.
-->
<script setup lang="ts">
import { computed } from 'vue'
import { STATES, type StateName, type Tone } from '../states.ts'

const props = defineProps<{ state?: StateName; tone?: Tone }>()
const known = computed(() => (props.state ? STATES[props.state] : null))
const tones: Record<Tone, string> = { neutral: 'bg-block', ok: 'bg-ok-block', wait: 'bg-wait-block', error: 'bg-error-block', action: 'bg-action text-on-action' }
</script>

<template>
  <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-0.5 text-help font-semibold whitespace-nowrap" :class="tones[known?.tone ?? tone ?? 'neutral']">
    <component :is="known.icon" v-if="known" :size="15" aria-hidden="true" />
    <slot>{{ known?.label }}</slot>
  </span>
</template>
