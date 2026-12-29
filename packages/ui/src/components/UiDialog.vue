<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Fenêtre par-dessus la page : au centre pour confirmer, en bas pour choisir. Garde le clavier à l'intérieur et se ferme avec Échap.
-->
<script setup lang="ts">
import { DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'reka-ui'

defineProps<{ title: string; text?: string; sheet?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogTrigger v-if="$slots.trigger" as-child><slot name="trigger" /></DialogTrigger>
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-40 bg-[#0009]" />
      <DialogContent
        class="fixed z-50 grid max-h-[85dvh] gap-3 overflow-y-auto bg-page p-5 text-ink"
        :class="sheet ? 'inset-x-0 bottom-0 mx-auto max-w-120 rounded-t-[20px]' : 'top-1/2 left-1/2 w-[calc(100%-32px)] max-w-90 -translate-1/2 rounded-card'"
        :aria-describedby="text ? undefined : ''"
      >
        <DialogTitle class="text-sub font-bold">{{ title }}</DialogTitle>
        <DialogDescription v-if="text">{{ text }}</DialogDescription>
        <slot :close="() => (open = false)" />
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
