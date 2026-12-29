<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Entoure un champ : son nom au-dessus, l'aide ou l'erreur en dessous, reliés pour les lecteurs d'écran.
-->
<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; help?: string; error?: string | null; optional?: boolean }>()
const id = useId()
</script>

<template>
  <div class="grid gap-1.5">
    <label :for="id" class="font-semibold">{{ label }} <span v-if="optional" class="font-normal text-soft">(facultatif)</span></label>
    <slot :id="id" :described-by="error || help ? `${id}-aide` : undefined" :invalid="Boolean(error)" />
    <p v-if="error || help" :id="`${id}-aide`" class="text-help" :class="error ? 'text-error' : 'text-soft'" :role="error ? 'alert' : undefined">{{ error || help }}</p>
  </div>
</template>
