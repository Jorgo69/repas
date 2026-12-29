<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Dessine un QR code, sans envoyer son contenu à un service extérieur.
-->
<script setup lang="ts">
import { encode } from 'uqr'
import { computed } from 'vue'

const props = defineProps<{ text: string; label: string }>()
const code = computed(() => encode(props.text, { border: 2 }))
const path = computed(() => code.value.data.flatMap((row, y) => row.map((dark, x) => (dark ? `M${x} ${y}h1v1h-1z` : ''))).join(''))
</script>

<template>
  <!-- Noir sur blanc dans les deux thèmes : un téléphone doit pouvoir le lire -->
  <svg role="img" :aria-label="label" :viewBox="`0 0 ${code.size} ${code.size}`" class="w-48 rounded-control bg-[#fff]"><path :d="path" fill="#000" /></svg>
</template>
