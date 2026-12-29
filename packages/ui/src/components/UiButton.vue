<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: Bouton. Sur un appel en cours, il attend la réponse : un second appui est impossible.
-->
<script setup lang="ts">
import { cva } from 'class-variance-authority'
import { computed, ref } from 'vue'
import { cx } from '../cx.ts'

const props = defineProps<{
  variant?: 'primary' | 'secondary' | 'quiet' | 'danger' | 'share'
  /** Prend toute la largeur, pour l'action principale en bas d'écran */
  block?: boolean
  /** Icône seule : le nom de l'action est obligatoire dans « label » */
  icon?: boolean
  label?: string
  disabled?: boolean
  pending?: boolean
  type?: 'button' | 'submit'
  /** Adresse : le bouton devient un lien */
  href?: string
  /** Action à lancer ; le bouton attend la fin de la promesse */
  action?: () => unknown
}>()

const running = ref(false)
const busy = computed(() => props.pending || running.value)

const styles = cva(
  'inline-flex min-h-12 items-center justify-center gap-2 rounded-control border-[1.5px] border-transparent px-4 font-semibold no-underline transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-45 aria-busy:cursor-progress',
  {
    variants: {
      variant: {
        primary: 'bg-action text-on-action hover:bg-action-hover',
        secondary: 'border-link text-link hover:bg-block',
        quiet: 'text-link hover:bg-block',
        danger: 'border-error text-error hover:bg-error-block',
        share: 'bg-ok text-on-action',
      },
      block: { true: 'min-h-13 w-full' },
      icon: { true: 'w-12 px-0' },
    },
    defaultVariants: { variant: 'primary' },
  },
)

/** Lance l'action une seule fois, même si la personne appuie plusieurs fois. */
async function run(): Promise<void> {
  if (!props.action || busy.value) return
  running.value = true
  try {
    await props.action()
  } finally {
    running.value = false
  }
}
</script>

<template>
  <component
    :is="href ? 'a' : 'button'"
    :href="href"
    :type="href ? undefined : (type ?? 'button')"
    :disabled="href ? undefined : disabled || busy"
    :aria-busy="busy || undefined"
    :aria-label="label"
    :class="cx(styles({ variant, block, icon }))"
    @click="run"
  >
    <span v-if="busy" class="size-4.5 animate-spin rounded-full border-[2.5px] border-current border-r-transparent" aria-hidden="true" />
    <slot v-if="!(busy && icon)" />
  </component>
</template>
