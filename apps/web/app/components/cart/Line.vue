<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Un plat du panier : photo, choix, quantité, prix. Le même au panier et au moment de payer.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 09:49
-->
<script setup lang="ts">
import { UiButton, UiCounter, UiPhoto, money, type PhotoUrls } from '@repas/ui'
import { Trash2 } from '@lucide/vue'

defineProps<{ line: { item: CartItem; dish: CartDish & { photo: PhotoUrls | null }; unit: number; options: CartOption[] }; error?: string | null; compact?: boolean }>()
const emit = defineEmits<{ change: [quantity: number] }>()
</script>

<template>
  <div class="grid gap-x-3 gap-y-2" :class="!compact && 'grid-cols-[72px_minmax(0,1fr)] sm:grid-cols-[96px_minmax(0,1fr)]'">
    <span v-if="!compact" class="aspect-square overflow-hidden rounded-control"><UiPhoto :photo="line.dish.photo" alt="" sizes="96px" /></span>
    <div class="grid content-start gap-0.5">
      <div class="flex justify-between gap-3"><b>{{ line.dish.name }}</b><b class="whitespace-nowrap tabular-nums">{{ money(line.unit * line.item.quantity) }}</b></div>
      <p v-if="line.options.length" class="text-soft">{{ line.options.map((option) => option.name).join(', ') }}</p>
      <p v-if="line.item.quantity > 1" class="text-help text-soft tabular-nums">{{ money(line.unit) }} l’un</p>
    </div>
    <div class="flex items-center justify-between gap-3" :class="!compact && 'col-span-2 sm:col-span-1 sm:col-start-2'">
      <UiCounter :model-value="line.item.quantity" :label="`Quantité de ${line.dish.name}`" :min="1" :max="Math.max(1, Math.min(line.dish.left, line.dish.max_per_customer ?? 100))" @update:model-value="emit('change', $event ?? 1)" />
      <UiButton variant="quiet" :label="`Enlever ${line.dish.name}`" @click="emit('change', 0)"><Trash2 :size="20" aria-hidden="true" />Enlever</UiButton>
    </div>
    <p v-if="error" class="col-span-full font-semibold text-error" role="alert">{{ error }}</p>
  </div>
</template>
