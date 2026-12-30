<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 10:09
  @ Description: Catégories en images : on reconnaît un plat plus vite qu'on ne lit son nom. Une seule à la fois.
-->
<script setup lang="ts">
import { UiPhoto, type PhotoUrls } from '@repas/ui'
import { Utensils } from '@lucide/vue'

const props = defineProps<{ categories: { id: string; name: string; photo: PhotoUrls | null }[] }>()
const model = defineModel<string | undefined>()
const options = computed(() => [{ id: undefined, name: 'Tout', photo: null }, ...props.categories])
</script>

<template>
  <div role="group" aria-label="Catégories" class="-mx-4 flex gap-3 overflow-x-auto px-4 py-2 lg:gap-6">
    <button v-for="one in options" :key="one.id ?? 'tout'" type="button" :aria-pressed="model === one.id" class="group flex w-19 shrink-0 flex-col items-center gap-1.5 rounded-control text-center text-help lg:w-24" @click="model = one.id">
      <span class="grid size-17 place-items-center overflow-hidden rounded-full bg-block text-link ring-1 ring-line ring-offset-2 ring-offset-page group-hover:ring-link group-aria-pressed:ring-3 group-aria-pressed:ring-action lg:size-21"><Utensils v-if="!one.id" :size="28" aria-hidden="true" /><UiPhoto v-else :photo="one.photo" alt="" sizes="84px" eager /></span>
      <span class="leading-tight group-aria-pressed:font-bold">{{ one.name }}</span>
    </button>
  </div>
</template>
