<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Champ pour un montant en francs : les milliers s'espacent pendant la frappe, la valeur rendue est un nombre.
-->
<script setup lang="ts">
import { computed } from 'vue'
import { digits, parseMoney } from '../money.ts'
import UiInput from './UiInput.vue'

defineProps<{ label: string; help?: string; error?: string | null; optional?: boolean }>()
const amount = defineModel<number | null>({ default: null })
const text = computed({ get: () => (amount.value === null ? '' : digits(amount.value)), set: (typed: string) => (amount.value = parseMoney(typed)) })
</script>

<template>
  <UiInput v-model="text" :label :help :error :optional inputmode="numeric" autocomplete="off" input-class="tabular-nums">
    <template #after><span aria-hidden="true">F</span></template>
  </UiInput>
</template>
