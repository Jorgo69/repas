<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Liste de choix qui s'ouvre en bas de l'écran, avec de grandes lignes faciles à toucher.
-->
<script setup lang="ts" generic="T extends string">
import { ChevronDown } from '@lucide/vue'
import { computed, ref, useId } from 'vue'
import UiChoice from './UiChoice.vue'
import UiDialog from './UiDialog.vue'
import UiField from './UiField.vue'

const props = defineProps<{ label: string; options: { value: T; label: string; help?: string }[]; placeholder?: string; help?: string; error?: string | null; optional?: boolean }>()
const model = defineModel<T>()
const open = ref(false)
const name = useId()
const chosen = computed(() => props.options.find((option) => option.value === model.value)?.label)

/** Retient le choix et ferme la liste aussitôt. */
function choose(value: T): void {
  model.value = value
  open.value = false
}
</script>

<template>
  <UiField v-slot="{ id, describedBy, invalid }" :label :help :error :optional>
    <button
      :id
      type="button"
      aria-haspopup="dialog"
      :aria-describedby="describedBy"
      class="flex min-h-13 w-full items-center justify-between gap-2 rounded-control border-[1.5px] bg-page px-3.5 text-left"
      :class="invalid ? 'border-error' : 'border-edge'"
      @click="open = true"
    >
      <span :class="!chosen && 'text-soft'">{{ chosen ?? placeholder ?? 'Choisir' }}</span>
      <ChevronDown :size="20" aria-hidden="true" />
    </button>
    <UiDialog v-model:open="open" :title="label" sheet>
      <div role="radiogroup" :aria-label="label">
        <UiChoice v-for="option in options" :key="option.value" type="radio" :name :value="option.value" :label="option.label" :help="option.help" :model-value="model" @update:model-value="choose(option.value)" />
      </div>
    </UiDialog>
  </UiField>
</template>
