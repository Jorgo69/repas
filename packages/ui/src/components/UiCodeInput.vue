<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Champ pour un code reçu par email ou SMS. Le téléphone le propose tout seul ; un code collé avec des espaces est accepté.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 21:32
-->
<script setup lang="ts">
import { computed } from 'vue'
import UiInput from './UiInput.vue'

const props = withDefaults(defineProps<{ label?: string; length?: number; help?: string; error?: string | null }>(), { label: 'Code reçu', length: 6 })
const emit = defineEmits<{ complete: [code: string] }>()
const code = defineModel<string>({ default: '' })
const text = computed({
  get: () => code.value,
  set: (typed: string) => {
    // Gardé à part : relu tout de suite, le modèle donnerait encore l'ancienne valeur
    const digits = typed.replace(/\D/g, '').slice(0, props.length)
    code.value = digits
    // Le dernier chiffre suffit : pas de bouton à chercher
    if (digits.length === props.length) emit('complete', digits)
  },
})
</script>

<template>
  <UiInput v-model="text" :label :help :error inputmode="numeric" autocomplete="one-time-code" input-class="text-center text-title font-bold tracking-[0.4em] tabular-nums" />
</template>
