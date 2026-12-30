<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Fenêtre par-dessus la page : au centre pour confirmer, en bas pour choisir. Garde le clavier à l'intérieur et se ferme avec Échap.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 09:49
-->
<script setup lang="ts">
import { X } from '@lucide/vue'
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'reka-ui'
import UiButton from './UiButton.vue'

defineProps<{ title: string; text?: string; sheet?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogTrigger v-if="$slots.trigger" as-child><slot name="trigger" /></DialogTrigger>
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-40 bg-[#0009]" />
      <DialogContent
        class="fixed z-50 bg-page text-ink"
        :class="[
          sheet ? 'inset-x-0 bottom-0 mx-auto max-w-120 rounded-t-[20px]' : 'top-1/2 left-1/2 w-[calc(100%-32px)] max-w-90 -translate-1/2 rounded-card',
          $slots.media ? 'flex max-h-[92dvh] flex-col overflow-hidden lg:inset-auto lg:top-1/2 lg:left-1/2 lg:max-h-[88dvh] lg:w-[calc(100%-64px)] lg:max-w-4xl lg:-translate-1/2 lg:rounded-card' : 'grid max-h-[85dvh] gap-3 overflow-y-auto p-5',
        ]"
        :aria-describedby="text ? undefined : ''"
      >
        <!-- Avec une photo : au-dessus sur téléphone, à gauche sur ordinateur. L'action reste visible en bas. -->
        <template v-if="$slots.media">
          <div class="grid min-h-0 overflow-y-auto lg:grid-cols-2">
            <div class="h-44 lg:h-auto lg:min-h-100"><div class="h-full lg:sticky lg:top-0 lg:max-h-[calc(88dvh-5.5rem)]"><slot name="media" /></div></div>
            <div class="grid content-start gap-4 p-5">
              <DialogTitle class="text-title font-bold lg:pr-12">{{ title }}</DialogTitle>
              <DialogDescription v-if="text" class="text-soft">{{ text }}</DialogDescription>
              <slot :close="() => (open = false)" />
            </div>
          </div>
          <div v-if="$slots.footer" class="shrink-0 border-t border-line px-5 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]"><slot name="footer" /></div>
          <DialogClose as-child><UiButton variant="secondary" icon label="Fermer" class="absolute top-3 right-3 bg-page"><X :size="22" aria-hidden="true" /></UiButton></DialogClose>
        </template>
        <template v-else>
          <DialogTitle class="text-sub font-bold">{{ title }}</DialogTitle>
          <DialogDescription v-if="text">{{ text }}</DialogDescription>
          <slot :close="() => (open = false)" />
        </template>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
