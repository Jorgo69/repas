<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:42
  @ Description: Choisit une photo, la montre tout de suite, l'envoie, puis dit si elle est acceptée.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:52
-->
<script setup lang="ts">
import { Camera, LoaderCircle } from '@lucide/vue'
import { computed, onUnmounted, ref, useId } from 'vue'
import { shrinkPhoto } from '../shrink.ts'

export interface SentPhoto { id: string; state: 'checking' | 'published' | 'held' | 'refused'; reason: string | null; preview: string | null }

const props = defineProps<{
  label: string
  help?: string
  error?: string | null
  /** Photo déjà en place */
  current?: string | null
  /** Envoie le fichier */
  send: (file: File) => Promise<SentPhoto>
  /** Relit l'état ; absent quand il n'y a pas de contrôle à attendre */
  follow?: (id: string) => Promise<SentPhoto>
}>()
/** Identifiant de la photo envoyée */
const model = defineModel<string | null>({ default: null })

const id = useId()
const shown = ref<string | null>(null)
const sent = ref<SentPhoto | null>(null)
const failure = ref<string | null>(null)
/** Envoi en cours : le formulaire attend, sinon la photo se perdrait sans un mot */
const sending = defineModel<boolean>('sending', { default: false })
let timer: ReturnType<typeof setTimeout> | undefined
let localUrl: string | null = null

const problem = computed(() => failure.value ?? (sent.value?.state === 'refused' ? sent.value.reason : null) ?? props.error)
const status = computed(() => {
  if (sending.value) return 'Envoi…'
  if (sent.value?.state === 'checking') return 'Contrôle en cours. Vous pouvez continuer.'
  return sent.value?.state === 'held' ? 'Notre équipe vérifie cette photo. Vous pouvez continuer.' : null
})

/** Libère l'image locale et arrête le suivi. */
function reset(): void {
  clearTimeout(timer)
  if (localUrl) URL.revokeObjectURL(localUrl)
  localUrl = null
}
onUnmounted(reset)

/** Suit le contrôle, de moins en moins souvent, pendant une minute environ. */
function watchState(tries = 0): void {
  if (!props.follow || sent.value?.state !== 'checking' || tries > 12) return
  timer = setTimeout(async () => {
    // Coupure de réseau : on réessaiera au tour suivant
    const next = await props.follow!(sent.value!.id).catch(() => null)
    if (next) sent.value = next
    if (sent.value?.state === 'refused') model.value = null
    watchState(tries + 1)
  }, 1500 + tries * 500)
}

/** Montre la photo du téléphone, puis l'envoie. */
async function picked(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  // Vidé pour pouvoir reprendre la même photo
  input.value = ''
  if (!file) return
  reset()
  sent.value = null
  failure.value = null
  shown.value = localUrl = URL.createObjectURL(file)
  sending.value = true
  try {
    sent.value = await props.send(await shrinkPhoto(file))
    model.value = sent.value.id
    watchState()
  } catch (error) {
    failure.value = error instanceof Error ? error.message : 'La photo n’est pas partie. Réessayez.'
    model.value = null
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <div class="grid gap-1.5">
    <span class="font-semibold">{{ label }}</span>
    <label :for="id" class="relative grid aspect-4/3 w-full max-w-90 cursor-pointer place-items-center overflow-hidden rounded-card border-[1.5px] border-dashed bg-block text-link focus-within:ring-2 focus-within:ring-link" :class="problem ? 'border-error' : 'border-edge'">
      <img v-if="shown ?? current" :src="(shown ?? current)!" alt="" class="absolute inset-0 size-full object-cover" :class="{ 'opacity-60': sending || sent?.state === 'refused' }" />
      <!-- En bas dès qu'il y a une photo, pour ne pas la cacher -->
      <span class="relative flex min-h-12 items-center gap-2 rounded-control bg-page px-4 font-semibold" :class="(shown ?? current) && 'mb-3 self-end'">
        <component :is="sending ? LoaderCircle : Camera" :size="20" :class="{ 'animate-spin': sending }" aria-hidden="true" />{{ (shown ?? current) ? 'Changer la photo' : 'Choisir une photo' }}
      </span>
      <input :id type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="sending" :aria-label="label" :aria-describedby="`${id}-aide`" :aria-invalid="Boolean(problem) || undefined" @change="picked" />
    </label>
    <span :id="`${id}-aide`" role="status" class="text-help" :class="problem ? 'font-semibold text-error' : 'text-soft'">{{ problem ?? status ?? help }}</span>
  </div>
</template>
