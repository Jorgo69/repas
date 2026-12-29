<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:38
  @ Description: Partager une vente : l'image prête pour le statut et le lien, en un geste.
-->
<script setup lang="ts">
import { UiButton, UiNotice, showToast } from '@repas/ui'
import { Share2 } from '@lucide/vue'

const props = defineProps<{ slug: string; text: string }>()
const { public: { apiUrl } } = useRuntimeConfig()
const image = computed(() => `${apiUrl}/v1/sales/${props.slug}/image/status`)
const link = computed(() => `${location.origin}/vente/${props.slug}`)
const failed = ref(false)

/** Ouvre le partage du téléphone avec l'image. Sans lui, ouvre WhatsApp avec le lien. */
async function share(): Promise<void> {
  failed.value = false
  const message = `${props.text}\n${link.value}`
  try {
    const blob = await (await fetch(image.value)).blob()
    const files = [new File([blob], 'vente.jpg', { type: 'image/jpeg' })]
    if (navigator.canShare?.({ files })) return await navigator.share({ files, text: message })
  } catch (error) {
    // Partage fermé par la personne : rien à dire
    if (error instanceof DOMException && error.name === 'AbortError') return
  }
  failed.value = !window.open(`https://wa.me/?text=${encodeURIComponent(message)}`, '_blank')
}

/** Copie le lien. */
async function copy(): Promise<void> {
  await navigator.clipboard.writeText(link.value)
  showToast({ text: 'Lien copié' })
}
</script>

<template>
  <div class="grid gap-3">
    <img :src="image" alt="Image à partager" width="1080" height="1920" class="mx-auto h-auto w-40 rounded-card" loading="lazy" />
    <UiButton variant="share" block :action="share"><Share2 :size="20" aria-hidden="true" />Partager sur WhatsApp</UiButton>
    <UiButton variant="secondary" block @click="copy">Copier le lien</UiButton>
    <UiButton variant="quiet" :href="`/vente/${slug}`">Voir comme un client</UiButton>
    <UiNotice v-if="failed" tone="wait">Le partage ne s’est pas ouvert. Copiez le lien.</UiNotice>
  </div>
</template>
