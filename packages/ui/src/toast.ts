/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:10
 * @ Description: Notifications courtes, avec une action possible comme « Annuler ». Une seule à la fois.
 */

import { readonly, ref } from 'vue'

export interface Toast { text: string; actionLabel?: string; action?: () => void }
const current = ref<Toast | null>(null)
let timer: ReturnType<typeof setTimeout> | undefined

/** Montre une notification pendant six secondes, le temps de lire et d'agir. */
export function showToast(toast: Toast): void {
  clearTimeout(timer)
  current.value = toast
  timer = setTimeout(hideToast, 6000)
}

/** Ferme la notification. */
export function hideToast(): void {
  clearTimeout(timer)
  current.value = null
}

export const currentToast = readonly(current)
