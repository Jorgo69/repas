<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Champ pour un numéro de téléphone du Bénin. Rend le numéro international, ou une valeur vide tant qu'il est incomplet.
-->
<script setup lang="ts">
import { ref, watch } from 'vue'
import { readablePhone, toE164 } from '../phone.ts'
import UiInput from './UiInput.vue'

defineProps<{ label: string; help?: string; error?: string | null; optional?: boolean }>()
const phone = defineModel<string>({ default: '' })
const text = ref(phone.value ? readablePhone(phone.value) : '')

// Ce que la personne tape reste tel quel : on ne déplace pas ses chiffres pendant la frappe
watch(text, (typed) => (phone.value = toE164(typed) ?? ''))
</script>

<template>
  <UiInput v-model="text" :label :help :error :optional type="tel" inputmode="tel" autocomplete="tel-national" placeholder="01 97 00 00 00" input-class="tabular-nums">
    <template #before><span class="tabular-nums text-soft">+229</span></template>
  </UiInput>
</template>
