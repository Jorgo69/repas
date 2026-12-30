<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Compteur : moins, nombre, plus. Le nombre se tape aussi, et reste toujours entre les limites.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue'
import { keepDigits } from '../digits.ts'
import UiButton from './UiButton.vue'

const props = withDefaults(defineProps<{ label: string; min?: number; max?: number }>(), { min: 0, max: 999 })
const count = defineModel<number>({ default: 0 })

/** Garde le nombre entre le minimum et le maximum. */
function set(value: number): void {
  count.value = Math.min(props.max, Math.max(props.min, Number.isFinite(value) ? Math.trunc(value) : props.min))
}

/** Une lettre n'entre pas dans une quantité. */
function onlyDigits(event: Event): void {
  const field = event.target as HTMLInputElement
  if (/\D/.test(field.value)) field.value = keepDigits(field.value)
}

/** Lit le nombre tapé, puis remet le champ à la valeur retenue. */
function typed(event: Event): void {
  const field = event.target as HTMLInputElement
  set(parseInt(field.value, 10))
  field.value = String(count.value)
}
</script>

<template>
  <div role="group" :aria-label="label" class="inline-flex items-center gap-1">
    <UiButton variant="secondary" icon :label="`Moins : ${label}`" :disabled="count <= min" @click="set(count - 1)"><Minus :size="20" /></UiButton>
    <input :value="count" inputmode="numeric" :aria-label="label" class="h-12 w-13 rounded-control bg-transparent text-center font-bold tabular-nums" @input="onlyDigits" @change="typed" />
    <UiButton variant="secondary" icon :label="`Plus : ${label}`" :disabled="count >= max" @click="set(count + 1)"><Plus :size="20" /></UiButton>
  </div>
</template>
