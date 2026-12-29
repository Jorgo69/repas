<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Photo d'un plat ou d'une boutique : le téléphone choisit la plus petite taille utile. Sans photo, une place neutre.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
-->
<script setup lang="ts">
import { Utensils } from '@lucide/vue'

export interface PhotoUrls { small: string; medium?: string | null; large?: string | null }
defineProps<{ photo?: PhotoUrls | null; alt: string; sizes?: string; eager?: boolean }>()

/** Liste des tailles prêtes, pour l'attribut srcset. */
function sources(photo: PhotoUrls): string {
  return [[photo.small, 320], [photo.medium, 800], [photo.large, 1280]].filter(([url]) => url).map(([url, width]) => `${url} ${width}w`).join(', ')
}
</script>

<template>
  <img v-if="photo" :src="photo.small" :srcset="sources(photo)" :sizes="sizes ?? '100vw'" :alt :loading="eager ? 'eager' : 'lazy'" decoding="async" class="size-full object-cover" />
  <span v-else :role="alt ? 'img' : undefined" :aria-label="alt || undefined" :aria-hidden="!alt || undefined" class="grid size-full place-items-center bg-block text-soft"><Utensils :size="28" aria-hidden="true" /></span>
</template>
