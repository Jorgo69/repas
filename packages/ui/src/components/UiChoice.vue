<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Une ligne à cocher : toute la ligne se touche, le prix est à droite. Case, choix unique ou interrupteur.
-->
<script setup lang="ts">
defineProps<{ type?: 'checkbox' | 'radio' | 'switch'; label: string; help?: string; aside?: string; value?: string; name?: string; disabled?: boolean }>()
const model = defineModel<boolean | string | string[]>()
</script>

<template>
  <label class="flex min-h-13 items-center gap-3 border-b border-line py-2" :class="[type === 'switch' && 'flex-row-reverse justify-between', disabled && 'text-soft']">
    <input
      v-model="model"
      :type="type === 'radio' ? 'radio' : 'checkbox'"
      :role="type === 'switch' ? 'switch' : undefined"
      :value
      :name
      :disabled
      :class="type === 'switch'
        ? 'relative h-7 w-12 shrink-0 appearance-none rounded-full bg-edge transition-colors duration-150 after:absolute after:top-[3px] after:left-[3px] after:size-5.5 after:rounded-full after:bg-on-action after:transition-transform after:duration-150 checked:bg-ok checked:after:translate-x-5'
        : 'size-5.5 shrink-0 accent-action'"
    />
    <span class="grow">{{ label }}<span v-if="help" class="block text-help text-soft">{{ help }}</span></span>
    <span v-if="aside" class="shrink-0 tabular-nums">{{ aside }}</span>
  </label>
</template>
