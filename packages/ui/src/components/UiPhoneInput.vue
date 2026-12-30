<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Champ pour un numéro de téléphone du Bénin. Rend le numéro international, ou une valeur vide tant qu'il est incomplet.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Smartphone } from '@lucide/vue'
import { beninDigits, pairs, toE164 } from '../phone.ts'
import UiInput from './UiInput.vue'

defineProps<{ label: string; help?: string; error?: string | null; optional?: boolean }>()
const phone = defineModel<string>({ default: '' })
const digits = ref(beninDigits(phone.value))
// Un numéro posé par la page (saisie gardée, formulaire vidé) remplace ce qui est écrit
watch(phone, (value) => { if (value !== (toE164(digits.value) ?? '')) digits.value = beninDigits(value) })
const hint = ref<string | null>(null)
/** Dix chiffres, par deux. Une lettre n'entre pas, et on dit pourquoi. */
const text = computed({
  get: () => pairs(digits.value),
  set: (typed: string) => {
    hint.value = /[^\d\s+().-]/.test(typed) ? 'Des chiffres seulement.' : null
    digits.value = beninDigits(typed)
    phone.value = toE164(digits.value) ?? ''
  },
})
/** En quittant le champ : ce qui manque, avec la solution. */
function check(): void {
  if (!digits.value || phone.value) hint.value = null
  else if (digits.value.length === 8) hint.value = `Ajoutez 01 devant : 01 ${pairs(digits.value)}`
  else hint.value = digits.value.length < 10 ? 'Il manque des chiffres. Exemple : 01 97 00 00 00.' : 'Ce numéro n’existe pas. Exemple : 01 97 00 00 00.'
}
</script>

<template>
  <UiInput v-model="text" :label :help :error="hint ?? error" :optional type="tel" inputmode="tel" autocomplete="tel-national" placeholder="01 97 00 00 00" input-class="tabular-nums" @blur="check">
    <template #before><Smartphone :size="20" class="shrink-0 text-soft" aria-hidden="true" /><span class="tabular-nums text-soft">+229</span></template>
  </UiInput>
</template>
