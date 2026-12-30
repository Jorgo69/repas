<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Champ de texte, avec un nom, une aide et une erreur. Peut porter un texte ou une icône avant et après.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:30
-->
<script setup lang="ts">
import { nextTick, type HTMLAttributes, type InputHTMLAttributes } from 'vue'
import { keepDecimal, keepDigits } from '../digits.ts'
import UiField from './UiField.vue'

defineOptions({ inheritAttrs: false })
const props = defineProps<{
  label: string
  help?: string
  error?: string | null
  optional?: boolean
  type?: InputHTMLAttributes['type']
  inputmode?: HTMLAttributes['inputmode']
  autocomplete?: string
  placeholder?: string
  maxlength?: number
  /** Plusieurs lignes */
  multiline?: boolean
  inputClass?: string
  /** Refuse tout le reste à la frappe : chiffres, ou nombre à virgule */
  only?: 'digits' | 'decimal'
}>()
const model = defineModel<string>({ default: '' })

/** Transmet la frappe, puis remet dans le champ la valeur retenue : un prix espacé, un code sans lettres. */
async function typed(event: Event): Promise<void> {
  const field = event.target as HTMLInputElement
  const clean = props.only === 'digits' ? keepDigits : props.only === 'decimal' ? keepDecimal : (text: string) => text
  // Chiffres placés avant le curseur, pour l'y remettre si le texte est réécrit
  const isNumber = props.inputmode === 'tel' || props.inputmode === 'numeric' || props.only !== undefined
  const before = isNumber ? keepDigits(field.value.slice(0, field.selectionStart ?? field.value.length)).length : null
  const raw = field.value
  model.value = clean(raw)
  await nextTick()
  if (field.value !== model.value) field.value = model.value
  if (before === null || field.value === raw) return
  let at = 0
  for (let seen = 0; at < field.value.length && seen < before; at++) if (/\d/.test(field.value[at]!)) seen++
  field.setSelectionRange(at, at)
}
</script>

<template>
  <UiField v-slot="{ id, describedBy, invalid }" :label :help :error :optional>
    <span
      class="flex min-h-13 items-center gap-2 rounded-control border-[1.5px] bg-page px-3.5 focus-within:border-link focus-within:ring-2 focus-within:ring-link"
      :class="invalid ? 'border-error' : 'border-edge'"
    >
      <slot name="before" />
      <component
        :is="multiline ? 'textarea' : 'input'"
        :id
        v-bind="$attrs"
        :value="model"
        :type="multiline ? undefined : (type ?? 'text')"
        :inputmode
        :autocomplete
        :placeholder
        :maxlength
        :rows="multiline ? 3 : undefined"
        :aria-invalid="invalid || undefined"
        :aria-describedby="describedBy"
        class="min-h-12 w-full min-w-0 bg-transparent outline-none placeholder:text-soft"
        :class="[multiline && 'resize-y py-3', inputClass]"
        @input="typed"
      />
      <slot name="after" />
    </span>
  </UiField>
</template>
